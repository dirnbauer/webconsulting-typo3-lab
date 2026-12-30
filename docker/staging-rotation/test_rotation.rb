require 'minitest/autorun'
require 'ostruct'
require_relative 'gitlab'

class RotationTest < Minitest::Test
  Trace = Struct.new(:text) do
    def raw(last_lines:)
      text.lines.last(last_lines).join
    end
  end

  def setup
    @input = {'healthy'=>true, 'sha'=>'abc', 'deployment'=>'test-42', 'started'=>30, 'used'=>40}
    @rotation = LabRotation.allocate
    @rotation.instance_variable_set(:@input, @input)
    @rotation.instance_variable_set(:@current, OpenStruct.new(user_id: 7, created_at: 10))
    @job = OpenStruct.new(status: 'success', user_id: 7, created_at: 15, started_at: 20, finished_at: 50)
    @job.trace = Trace.new("Waiting for Coolify deployment test-42\n" \
      "Healthy, password protected and excluded from indexing: abc")
  end

  def verified
    @rotation.verified?(@job, 'abc')
  end

  def test_matching_receipt
    assert verified
  end

  def test_refuse_stale_failed_or_unrelated_job
    {status: 'failed', user_id: 9, created_at: 9, started_at: 32, finished_at: 29}.each do |field, bad|
      original = @job[field]
      @job[field] = bad
      refute verified
      @job[field] = original
    end
  end

  def test_refuse_wrong_deployment_or_unused_token
    {'deployment'=>'test-43', 'healthy'=>false, 'used'=>29, 'sha'=>'def'}.each do |field, bad|
      original = @input[field]
      @input[field] = bad
      refute verified
      @input[field] = original
    end
  end

  def test_successful_skip_is_not_receipt
    @job.trace.text = 'Superseded staging release. Skipping.'
    refute verified
  end
end
