# Run inside GitLab via stdin. Never echo the input, exception messages or tokens.
class LabRotation
  NAME = 'Lab staging sync'.freeze
  PATH = 'extensions/webconsulting-typo3-lab'.freeze

  def initialize(input)
    @input = input
    @project = Project.find_by_full_path(PATH)
    @operator = User.find(input.fetch('maintainer'))
    @check = input.fetch('mode') == 'check'
  end

  def verify!(condition, reason)
    raise RuntimeError, reason unless condition
  end

  def variable(key, scope)
    v = @project.variables.find_by!(key: key, environment_scope: scope)
    verify!(v.protected? && v.raw? && v.hidden? && v.masked?, 'unprotected variable')
    v
  end

  def validate_bot(token)
    verify!(token && token.name == NAME && token.user.project_bot? &&
            @project.member(token.user)&.access_level == Gitlab::Access::DEVELOPER &&
            token.scopes.to_a == ['write_repository'], 'unexpected project bot')
    access = Gitlab::UserAccess.new(token.user, container: @project)
    verify!(access.can_push_to_branch?('develop') && !access.can_push_to_branch?('main'), 'branch permissions')
  end

  def retire(token)
    validate_bot(token)
    response = ResourceAccessTokens::RevokeService.new(@operator, @project, token).execute
    verify!(response.success? && token.reload.revoked?, 'revocation failed')
  end

  def install
    @step = 'creating project bot'
    response = ResourceAccessTokens::CreateService.new(@operator, @project,
      {name: NAME, scopes: ['write_repository'], access_level: Gitlab::Access::DEVELOPER,
       expires_at: (Date.current + 360).to_s}).execute
    verify!(response.success?, 'creation failed')
    candidate = response.payload.fetch(:access_token)
    begin
      @step = 'validating new project bot'
      validate_bot(candidate)
      verify!(candidate.active? && PersonalAccessToken.find_by_token(candidate.token)&.id == candidate.id,
              'invalid candidate')
      @step = 'switching protected variables'
      # Both writes use the CI database. Never replace a concurrent manual change.
      Ci::Variable.transaction do
        [@sync, @deploy].each do |v|
          original = v.value
          verify!(v.lock!.value == original, 'variable changed')
        end
        @sync.update!(value: candidate.token)
        @deploy.update!(value: @input.fetch('secret'))
        verify!(@sync.reload.value == candidate.token && @deploy.reload.value == @input['secret'], 'readback')
      end
    rescue StandardError
      # In an uncertain commit state, keep both tokens until reconciliation.
      retire(candidate) if @sync.reload.value != candidate.token
      raise
    end
    'switched'
  end

  def verified?(job, sha)
    return false unless job.status == 'success' && job.user_id == @current.user_id &&
      job.created_at > @current.created_at && @input['healthy'] && @input['sha'] == sha &&
      @input['started'].between?(job.started_at.to_i, job.finished_at.to_i) &&
      @input['used'] >= @input['started']
    # A superseded CI job can exit successfully without doing a deployment.
    trace = job.trace.raw(last_lines: 40).to_s
    trace.include?("Waiting for Coolify deployment #{@input.fetch('deployment')}") &&
      trace.include?("Healthy, password protected and excluded from indexing: #{sha}")
  end

  def confirm
    @step = 'checking staging deployment receipt'
    head = @project.repository.commit('develop')
    verify!(head && head.parent_ids.size == 2 && head.title == "Sync Lab staging from live #{head.parent_ids[1]}", 'unexpected staging head')
    pipeline = @project.ci_pipelines.where(ref: 'develop', sha: head.id, source: :push).order(id: :desc).first!
    job = pipeline.builds.where(name: 'deploy-staging').order(id: :desc).first!
    after = @current.created_at
    if job.created_at > after
      if verified?(job, head.id)
        @step = 'retiring previous project bot'
        retire(@previous) if @previous
        return 'verified'
      end
      verify!(!%w[failed canceled].include?(job.status), 'deployment failed')
    elsif after <= 1.day.ago && job.status == 'success' && @input['healthy'] && @input['sha'] == head.id &&
        @project.repository.commit('main').id == head.parent_ids[1]
      # An idle Lab needs no new production release. Replay just staging once.
      @step = 'requesting staging verification'
      response = Ci::RetryJobService.new(@project, @current.user).execute(job)
      verify!(response.success?, 'staging retry rejected')
      puts 'LAB: staging verification scheduled'
    end
    verify!(after > 3.days.ago, 'no verified deployment in three days')
    'waiting'
  end

  def run
    @step = 'checking Lab identity and permissions'
    verify!(@project.full_path == PATH && @project.default_branch == 'main' &&
            Ability.allowed?(@operator, :admin_cicd_variables, @project) &&
            Ability.allowed?(@operator, :manage_resource_access_tokens, @project), 'missing authority')
    @sync = variable('LAB_SYNC_TOKEN', 'staging-sync')
    @deploy = variable('LAB_STAGING_TOKEN_B64', 'staging')
    verify!(variable('LAB_STAGING_UUID', 'staging').value == @input['uuid'], 'wrong application')
    @current = PersonalAccessToken.find_by_token(@sync.value)
    validate_bot(@current)
    puts "LAB: GitLab staging token expires #{@current.expires_at}"
    puts 'LAB: warning - GitLab token expires within 30 days' if @current.expires_at <= Date.current + 30
    tokens = PersonalAccessToken.where(user_id: @project.bots.pluck(:id), name: NAME, revoked: false).order(:id).to_a
    verify!(tokens.size.between?(1, 2) && tokens.include?(@current), 'unexpected token inventory')
    @previous = (tokens - [@current]).first
    assigned = Base64.strict_decode64(@deploy.value).split('|').first.to_i
    old, latest = @input.values_at('old', 'latest')
    verify!([old, latest].include?(assigned), 'unrecognised staging token')
    return 'checked' if @check
    if old == latest
      verify!(!@previous && @current.active? && @current.expires_at > Date.current + 29, 'check token expiry')
      return 'checked'
    end
    if assigned == old
      # Recover an interruption before the atomic variable switch.
      if @previous
        verify!(@previous.id > @current.id && @previous.last_used_at.nil?, 'ambiguous candidate')
        retire(@previous)
      end
      return 'unused' unless @input['secret']
      verify!(Base64.strict_decode64(@input['secret']).split('|').first.to_i == latest, 'wrong replacement')
      return install
    end
    verify!(@current.active? && (!@previous || @previous.id < @current.id), 'unexpected previous token')
    confirm
  rescue StandardError => e
    puts "LAB: failed while #{@step} at line #{e.backtrace.first[/:(\d+)/, 1]}"
    raise
  end
end

if defined?(lab_input)
  begin
    puts "RESULT #{LabRotation.new(lab_input).run}"
  rescue StandardError
    exit 1
  end
end
