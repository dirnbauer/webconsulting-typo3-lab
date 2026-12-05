# WP1 — Database cleanup

Work package 1 of `docs/plans/2026-12-04-installation-overhaul-concept.md` (sections 1.2 and 4). Done 2026-12-04
on the local DDEV database only. Nothing was run against production, nothing committed.

Request: "cleanup db: nicht benötigte daten löschen. insbesondere deleted=1."

## Result in one table

| | Tables | Rows | MB |
|---|---:|---:|---:|
| Before (14:05, exact `COUNT(*)` per table) | 532 | 265,620 | 397.3 |
| After the run (`--execute`, 15:11) | 471 | 191,532 | 342.2 |
| After `OPTIMIZE` of the altered tables and a cache flush (15:16) | 471 | 178,337 | 317.7 |

What the run itself removed: 61 tables, 238 columns, 3 indexes and 73,658 rows. The last line also contains
traffic of other processes on the same database: page-cache rows and processed-file records that came back
while pages were rendered, nr-vault audit rows. Section "Per table" lists the cleanup's own changes.

The second dry run after `--execute` reported **"Nothing left to do"** in every step. Two consecutive dry runs gave
identical numbers.

## What was built

| File | Purpose |
|---|---|
| `packages/site_package/Classes/Command/DatabaseCleanupCommand.php` | `sitepackage:db:cleanup`: dry run by default, `--execute`, `--report=<file>`, `--step=<name or letter>` (repeatable, also `a,b,f`), `--quick-refindex` |
| `packages/site_package/Classes/DatabaseCleanup/CleanupPlanner.php` | read-only planning: which rows each step selects |
| `…/DatabaseCleanup/ProtectedTables.php` | what no step may change, and why |
| `…/DatabaseCleanup/SchemaRemovalPlan.php` | reads the schema analyser's "remove" suggestions into tables, columns and indexes |
| `…/DatabaseCleanup/RelationMap.php` | inline relations and MM sides from TCA |
| `…/DatabaseCleanup/PageTree.php` | connected pages, subtrees, which deleted pages may go |
| `…/DatabaseCleanup/QuietDataHandler.php`, `NullRecordHistoryStore.php` | the core delete path without a `sys_history` and `sys_log` row per removed record |
| `…/DatabaseCleanup/TableMetrics.php`, `CleanupReport.php` | rows/MB per table; console and Markdown report |
| `packages/site_package/Tests/Unit/DatabaseCleanup/*` | 15 unit tests (SQLite) for the planning logic |
| `.ddev/commands/host/lab-db-cleanup` | `ddev lab-db-cleanup`: snapshot before `--execute`, report under `var/db-cleanup/`, cache flush after |
| `.ddev/commands/host/lab-update` | ends with `--execute --step=deleted --step=orphans --step=rebuild --quick-refindex` before the cache flush (D5) |

Usage:

```bash
ddev lab-db-cleanup                      # dry run, report in var/db-cleanup/
ddev lab-db-cleanup --execute            # snapshot db-cleanup-<stamp>, then all steps, cache flush
ddev lab-db-cleanup --execute --step=a,b,f --no-snapshot
ddev exec vendor/bin/typo3 sitepackage:db:cleanup --step=schema   # one step, dry run
```

## The steps and what they did here

| Step | Selects | Removed locally |
|---|---|---|
| a deleted | every row with the TCA delete flag (70 tables), through DataHandler `deleteAction($table, $uid, true, true)` as `cleanup:deletedrecords` does; pages last, deepest first; then inline children and file references whose parent row is gone, repeated until a pass finds none | 18,949 flagged rows (cascade included: 42,088 → 24,510 rows in the touched tables), then 772 orphaned children |
| b orphans | translations whose original record is gone; records on pages that do not reach the root (`cleanup:orphanrecords` semantics); file references without `sys_file`; MM rows without one of their records; inline orphans again | 25 page translations, 1,454 MM rows; nothing on disconnected pages, no reference without file |
| c workspaces | deleted workspaces with their versions, versions of workspaces that do not exist; live workspaces are listed | the 12 deleted "VEE …" workspaces (they held no versions); 1, 4 and 20 kept |
| d schema | the schema analyser's remove suggestions (`SchemaMigrator::getUpdateSuggestions(…, true)`), list written to the report before anything is dropped | 61 tables, 238 columns, 3 indexes (lists below) |
| e transient | traces older than 30 days, record locks older than 2 h, expired BE/FE sessions, expired preview links, deleted redirects, processed-file records whose original or whose file is gone | 25 locks, 128 preview links, 5,836 processed-file records whose file is missing on disk |
| f rebuild | `referenceindex:update` (or with `--quick-refindex` an SQL purge of index rows of vanished records), `OPTIMIZE TABLE` for every table that lost rows or columns | index 94,338 → 74,681 rows; 71 tables optimised |

Durations of the run: a 49.5 s, b 0.6 s, c 0.2 s, d 3.7 s, e 0.3 s, **f 1,064 s** (the full reference index).

## Per table (the cleanup's own run, `--execute` report)

| Table | Rows before | Rows after | MB before | MB after |
|---|---:|---:|---:|---:|
| tt_content (after OPTIMIZE) | 10,054 | 10,054 | 193.70 | 184.67 |
| sys_refindex | 94,338 | 74,681 | 49.75 | 39.72 |
| tx_skillflow_file (dropped) | 1,233 | — | 14.61 | — |
| tx_powermail_domain_model_field | 8,908 | 432 | 7.55 | 0.34 |
| tx_news_domain_model_news | 3,178 | 150 | 7.34 | 0.42 |
| sys_file_processedfile | 6,982 | 1,906 | 6.47 | 1.77 |
| sys_file_reference | 10,096 | 7,169 | 6.30 | 4.72 |
| index_rel (dropped) | 21,294 | — | 5.03 | — |
| tx_nrllm_skill | 198 | 61 | 4.58 | 1.58 |
| pages | 1,344 | 1,120 | 4.16 | 3.98 |
| tx_skillflow_skill (dropped) | 145 | — | 3.55 | — |
| index_fulltext (dropped) | 113 | — | 2.52 | — |
| accordion_items | 804 | 652 | 2.16 | 1.59 |
| index_words (dropped) | 9,254 | — | 1.95 | — |
| tx_powermail_domain_model_page | 1,666 | 84 | 0.64 | 0.09 |
| tx_powermail_domain_model_form | 910 | 48 | 0.36 | 0.08 |
| sys_category_record_mm | 919 | 422 | 0.23 | 0.08 |
| tx_news_domain_model_news_tag_mm | 1,331 | 120 | 0.16 | 0.05 |
| tx_powermail_domain_model_mail | 45 | 44 | 0.17 | 0.17 |
| tx_powermail_domain_model_answer | 280 | 276 | 0.17 | 0.17 |
| be_users / be_groups | 17 / 6 | 6 / 3 | | |
| sys_workspace | 15 | 3 | | |
| **All tables** | **265,190** | **191,532** | **398.38** | **342.19** |

The Powermail tables are at 5 % (fields), 5 % (pages) and 5 % (forms) of their former size, as the concept
expected. The complete per-table table of the run (135 tables) is in the run's report,
`var/db-cleanup/2026-12-04-2-execute.md` inside the web container (`var/` is not synchronised to the host and
not in Git).

## Dropped tables (61)

| Table | Rows | MB | Suggested as |
|---|---:|---:|---:|
| cache_nr_mcp_agent_tools | 0 | 0.03 | ownerless |
| cache_nr_mcp_agent_tools_tags | 0 | 0.05 | ownerless |
| cache_opentagbridge | 0 | 0.03 | ownerless |
| cache_opentagbridge_tags | 0 | 0.05 | ownerless |
| cache_webcon_ai_assistant_tools | 0 | 0.03 | ownerless |
| cache_webcon_ai_assistant_tools_tags | 0 | 0.05 | ownerless |
| cache_webconsulting_ai_chat_tools | 0 | 0.03 | ownerless |
| cache_webconsulting_ai_chat_tools_tags | 0 | 0.05 | ownerless |
| card_pricing_feature_items | 16 | 0.09 | ownerless |
| company_stats_stats | 14 | 0.09 | ownerless |
| copyright_bar_link_items | 12 | 0.09 | ownerless |
| data_request_form_request_types | 16 | 0.09 | ownerless |
| desiderio_grande_icon_lead | 639 | 0.33 | ownerless |
| desiderio_grande_label_value | 1297 | 0.61 | ownerless |
| desiderio_grande_logo_item | 633 | 0.27 | ownerless |
| desiderio_grande_metric_item | 814 | 0.34 | ownerless |
| desiderio_grande_nav_item | 1919 | 0.80 | ownerless |
| desiderio_grande_person_item | 574 | 0.28 | ownerless |
| desiderio_grande_qa_item | 233 | 0.20 | ownerless |
| desiderio_grande_quote_item | 128 | 0.14 | ownerless |
| footer_centered_link_items | 16 | 0.09 | ownerless |
| index_config | 0 | 0.03 | ownerless |
| index_fulltext | 113 | 2.52 | ownerless |
| index_grlist | 113 | 0.05 | ownerless |
| index_phash | 113 | 0.09 | ownerless |
| index_rel | 21294 | 5.03 | ownerless |
| index_section | 113 | 0.08 | ownerless |
| index_stat_word | 0 | 0.03 | ownerless |
| index_words | 9254 | 1.95 | ownerless |
| navbar_sticky_nav_items | 14 | 0.09 | ownerless |
| table_content_column_items | 14 | 0.09 | ownerless |
| table_content_rows | 26 | 0.09 | ownerless |
| tx_nrllm_prompttemplate | 0 | 0.08 | ownerless |
| tx_nrmcpagent_mcp_server | 1 | 0.05 | ownerless |
| tx_skillflow_file | 1233 | 14.61 | ownerless |
| tx_skillflow_repository | 1 | 0.03 | ownerless |
| tx_skillflow_skill | 145 | 3.55 | ownerless |
| tx_typo3desktopconnector_mfa_challenge | 0 | 0.03 | ownerless |
| tx_typo3desktopconnector_render_ticket | 0 | 0.05 | ownerless |
| tx_typo3desktopconnector_token_revocation | 870 | 0.25 | ownerless |
| tx_webconaiassistant_conversation | 2 | 0.06 | ownerless |
| tx_webconaiassistant_instruction | 0 | 0.03 | ownerless |
| tx_webconaiassistant_message | 6 | 0.16 | ownerless |
| tx_webconmcpchatbridge_ai_review | 1 | 0.03 | ownerless |
| tx_webconmcpchatbridge_mention_conversation | 3 | 0.05 | ownerless |
| tx_webconmcpchatbridge_mention_task | 2 | 0.03 | ownerless |
| tx_webconmcpchatbridge_slack_conversation | 1 | 0.05 | ownerless |
| zzz_deleted_cache_shadcn_ui_tools | 0 | 0.03 | renamed earlier, drop |
| zzz_deleted_cache_shadcn_ui_tools_tags | 0 | 0.05 | renamed earlier, drop |
| zzz_deleted_tx_agentnexus_a2a_request | 1 | 0.02 | renamed earlier, drop |
| zzz_deleted_tx_agentnexus_a2a_task_log | 1 | 0.03 | renamed earlier, drop |
| zzz_deleted_tx_agentnexus_a2ui_inquiry | 0 | 0.03 | renamed earlier, drop |
| zzz_deleted_tx_agentnexus_agui_lead | 0 | 0.03 | renamed earlier, drop |
| zzz_deleted_tx_agentnexus_agui_run_log | 27 | 0.05 | renamed earlier, drop |
| zzz_deleted_tx_agentnexus_ap2_authorization | 0 | 0.02 | renamed earlier, drop |
| zzz_deleted_tx_agentnexus_ap2_mandate_log | 0 | 0.03 | renamed earlier, drop |
| zzz_deleted_tx_agentnexus_ucp_order | 0 | 0.02 | renamed earlier, drop |
| zzz_deleted_tx_agentnexus_ucp_order_log | 4 | 0.03 | renamed earlier, drop |
| zzz_deleted_tx_shadcnui_conversation | 1 | 0.06 | renamed earlier, drop |
| zzz_deleted_tx_shadcnui_instruction | 0 | 0.03 | renamed earlier, drop |
| zzz_deleted_tx_shadcnui_message | 1 | 0.05 | renamed earlier, drop |

Groups: `index_*` (indexed_search is not installed), caches of removed extensions (`cache_opentagbridge*`,
`cache_webcon_ai_assistant_tools*`, `cache_webconsulting_ai_chat_tools*`, `cache_nr_mcp_agent_tools*`),
`desiderio_grande_*` and nine other Desiderio collection tables of elements that no longer exist, the old
skillflow tables (skillflow 1.x keeps skills in nr-llm's `tx_nrllm_skill`), the typo3-desktop-connector, the
AI assistant and the MCP chat bridge, two tables nr-llm and nr-mcp-agent no longer declare, and 14 tables
TYPO3 had already renamed to `zzz_deleted_*`.

## Dropped columns (238 in 9 tables) and indexes (3)

A column was dropped only when neither SQL (ext_tables.sql, Content Blocks, TCA auto-columns — what the
analyser compares) nor the TCA columns of its table declare it. No column was kept for that reason: the TCA
check found none. "held values" counts rows with a value other than NULL, empty or 0 before the drop.

- **compliance_badges_items** — 1 column(s): `zzz_deleted_image`
- **pages** — 2 column(s): `tx_desideriogrande_theme`, `tx_skillflow_skills`
  - held values: `tx_desideriogrande_theme` (35)
- **sys_workspace** — 5 column(s): `tx_webconmcpchatbridge_ai_be_user`, `tx_webconmcpchatbridge_ai_instructions`, `tx_webconmcpchatbridge_ai_mode`, `tx_webconmcpchatbridge_ai_notify`, `tx_webconmcpchatbridge_ai_trigger_stage`
  - held values: `tx_webconmcpchatbridge_ai_be_user` (1), `tx_webconmcpchatbridge_ai_instructions` (1), `tx_webconmcpchatbridge_ai_mode` (3), `tx_webconmcpchatbridge_ai_notify` (2)
- **sys_workspace_stage** — 1 column(s): `tx_skillflow_skills`
- **tt_content** — 219 column(s): `animation`, `desiderio_announcementbar_variant`, `desiderio_card_image_position`, `desiderio_card_variant`, `desiderio_cardpricing_feature_items`, `desiderio_chart_color_variant`, `desiderio_chartbar_color_variant`, `desiderio_chartradar_fill_opacity`, `desiderio_chartsparkline_color_variant`, `desiderio_companystats_stats`, `desiderio_contentcolumns_columns`, `desiderio_contentgrid_columns`, `desiderio_copyrightbar_link_items`, `desiderio_counter_columns`, `desiderio_ctafloating_position`, `desiderio_datarequestform_request_types`, `desiderio_footercentered_link_items`, `desiderio_govheader_meta_items`, `desiderio_govheader_nav_items`, `desiderio_headerbanner_variant`, `desiderio_headersection_variant`, `desiderio_heroillustration_image_position`, `desiderio_legaldisclaimer_variant`, `desiderio_navbarsticky_nav_items`, `desiderio_tablecontent_column_items`, `desiderio_tablecontent_rows`, `desideriogrande_accordionfaq_questions`, `desideriogrande_advisoryboard_people`, `desideriogrande_alumnilist_people`, `desideriogrande_anchorbar_anchors`, `desideriogrande_awardsrow_awards`, `desideriogrande_beforeafterresult_measures`, `desideriogrande_casestudymetrics_metrics`, `desideriogrande_categorychips_chips`, `desideriogrande_certificationrow_certificates`, `desideriogrande_chapterlist_chapters`, `desideriogrande_clientlist_clients`, `desideriogrande_communitystats_stats`, `desideriogrande_contentsbox_entries`, `desideriogrande_contributorwall_people`, `desideriogrande_conversionappbadges_stores`, `desideriogrande_conversioncommunityjoin_places`, `desideriogrande_conversioncontactoptions_channels`, `desideriogrande_conversioncontactoptions_variant`, `desideriogrande_conversionctaproof_logos`, `desideriogrande_conversiondemobooking_agenda`, `desideriogrande_conversioneventsignup_facts`, `desideriogrande_conversionformintro_steps`, `desideriogrande_conversionleadmagnet_takeaways`, `desideriogrande_conversionofferdismissible_variant`, `desideriogrande_conversionpartnerenquiry_benefits`, `desideriogrande_conversionpathfork_paths`, `desideriogrande_conversionreferralinvite_steps`, `desideriogrande_conversiontrialsignup_reassurances`, `desideriogrande_dataallocationbreakdown_metrics`, `desideriogrande_databarcomparison_metrics`, `desideriogrande_databenchmarkcompare_rows`, `desideriogrande_datacomparisonmatrix_rows`, `desideriogrande_datacounterband_metrics`, `desideriogrande_datadistributionbars_metrics`, `desideriogrande_datakeyfigures_metrics`, `desideriogrande_datakpirow_metrics`, `desideriogrande_dataleaderboard_metrics`, `desideriogrande_datamethodnote_rows`, `desideriogrande_datametriclist_metrics`, `desideriogrande_datapercentring_metrics`, `desideriogrande_dataprogressbars_metrics`, `desideriogrande_dataroadmapprogress_metrics`, `desideriogrande_datascorecard_metrics`, `desideriogrande_datasharebar_metrics`, `desideriogrande_dataspectable_rows`, `desideriogrande_datastatuslist_metrics`, `desideriogrande_datatablecaption_rows`, `desideriogrande_datatrendstrip_metrics`, `desideriogrande_datauptimestrip_metrics`, `desideriogrande_definitionlist_entries`, `desideriogrande_directoryindex_entries`, `desideriogrande_downloadslist_files`, `desideriogrande_featurebeforeafter_variant`, `desideriogrande_featurebento_tiles`, `desideriogrande_featurecallouts_callouts`, `desideriogrande_featurechecklist_rows`, `desideriogrande_featuredisclosure_entries`, `desideriogrande_featuregrid_items`, `desideriogrande_featuregrid_variant`, `desideriogrande_featureindex_entries`, `desideriogrande_featureintegrations_logos`, `desideriogrande_featurelist_items`, `desideriogrande_featureoutcomes_metrics`, `desideriogrande_featureplatforms_platforms`, `desideriogrande_featurerail_items`, `desideriogrande_featureribbon_items`, `desideriogrande_featureroadmap_items`, `desideriogrande_featureshowcase_points`, `desideriogrande_featurespec_rows`, `desideriogrande_featuresteps_steps`, `desideriogrande_featuresteps_variant`, `desideriogrande_featurestickylist_items`, `desideriogrande_featuretabs_panels`, `desideriogrande_featureusecases_cases`, `desideriogrande_featureversus_rows`, `desideriogrande_featureworkflow_stages`, `desideriogrande_footerappbadges_links`, `desideriogrande_footerbrandnewsletter_links`, `desideriogrande_footercertifications_logos`, `desideriogrande_footercontactblock_links`, `desideriogrande_footercopyrightbar_links`, `desideriogrande_footercredits_rows`, `desideriogrande_footerfundingnote_logos`, `desideriogrande_footerimprintsummary_rows`, `desideriogrande_footerlanguagenote_links`, `desideriogrande_footerlegallinks_links`, `desideriogrande_footerlinkcolumns_links`, `desideriogrande_footerofficelist_items`, `desideriogrande_footeropeninghours_rows`, `desideriogrande_footerpagemeta_rows`, `desideriogrande_footerpaymentrow_logos`, `desideriogrande_footersitemap_links`, `desideriogrande_footersocialrow_links`, `desideriogrande_footerutilitycolumns_links`, `desideriogrande_footnotes_notes`, `desideriogrande_heroapp_stores`, `desideriogrande_herobackdrop_variant`, `desideriogrande_herochecklist_bullets`, `desideriogrande_herodocs_links`, `desideriogrande_heroevent_facts`, `desideriogrande_herologos_logos`, `desideriogrande_herometrics_metrics`, `desideriogrande_heroportal_routes`, `desideriogrande_heroproduct_variant`, `desideriogrande_heroprofile_links`, `desideriogrande_herosearch_suggestions`, `desideriogrande_jumplist_targets`, `desideriogrande_keytakeaways_points`, `desideriogrande_leadershiprow_people`, `desideriogrande_linkgrid_links`, `desideriogrande_logocloud_logos`, `desideriogrande_logowallclaim_logos`, `desideriogrande_mentorlist_people`, `desideriogrande_menucardgrid_items`, `desideriogrande_menufeatured_items`, `desideriogrande_menulist_items`, `desideriogrande_menuwithintro_items`, `desideriogrande_navcarousel_items`, `desideriogrande_officepeople_contacts`, `desideriogrande_openroles_roles`, `desideriogrande_outlinerail_entries`, `desideriogrande_pagination_pages`, `desideriogrande_partnergrid_partners`, `desideriogrande_personinterview_questions`, `desideriogrande_pressmentions_mentions`, `desideriogrande_pricingaddonlist_addons`, `desideriogrande_pricingaddonlist_variant`, `desideriogrande_pricingbundlepanel_contents`, `desideriogrande_pricingcalculator_inputs`, `desideriogrande_pricingcomparematrix_rows`, `desideriogrande_pricingcomparematrix_variant`, `desideriogrande_pricingdiscountnote_programmes`, `desideriogrande_pricingenterprisepanel_capabilities`, `desideriogrande_pricingfaq_questions`, `desideriogrande_pricingfaq_variant`, `desideriogrande_pricingguaranteeband_points`, `desideriogrande_pricingincludedchecklist_items`, `desideriogrande_pricinglicencetiers_tiers`, `desideriogrande_pricingonetimefees_fees`, `desideriogrande_pricingpaymentmethods_methods`, `desideriogrande_pricingplancard_features`, `desideriogrande_pricingplanchange_rules`, `desideriogrande_pricingplanchooser_routes`, `desideriogrande_pricingplanspotlight_features`, `desideriogrande_pricingquoterequest_steps`, `desideriogrande_pricingseatbands_bands`, `desideriogrande_pricingsingleprice_included`, `desideriogrande_pricingtcocompare_figures`, `desideriogrande_pricingtrialterms_terms`, `desideriogrande_pricingusagetable_rates`, `desideriogrande_proscons_points`, `desideriogrande_quicklinks_links`, `desideriogrande_quotecarousel_quotes`, `desideriogrande_relatedlinks_links`, `desideriogrande_resourcelinks_links`, `desideriogrande_reviewlist_reviews`, `desideriogrande_reviewscorerow_scores`, `desideriogrande_sectionindex_entries`, `desideriogrande_socialmentions_posts`, `desideriogrande_speakerlineup_speakers`, `desideriogrande_stepnav_steps`, `desideriogrande_stepshowto_steps`, `desideriogrande_tabbedsections_panels`, `desideriogrande_teamdepartments_people`, `desideriogrande_teamfacepile_people`, `desideriogrande_teamfunctioncolumns_people`, `desideriogrande_teamgrid_people`, `desideriogrande_teamlist_people`, `desideriogrande_teamstats_stats`, `desideriogrande_testimonialcarousel_quotes`, `desideriogrande_testimonialgrid_quotes`, `desideriogrande_timeline_entries`, `desideriogrande_trustsignals_signals`, `desideriogrande_usagecounterband_logos`, `email_placeholder`, `gradient_from`, `gradient_to`, `highlighted`, `input_placeholder`, `show_date`, `show_phone`, `show_rating`, `submit_text`, `testimonials`, `webconsulting_accent`, `webconsulting_business_context`, `webconsulting_display_mode`, `webconsulting_intro`, `webconsulting_placeholder`, `webconsulting_presets`, `webconsulting_scenario`, `webconsulting_show_events`, `webconsulting_success_message`
  - held values: `desiderio_datarequestform_request_types` (3), `email_placeholder` (3), `input_placeholder` (6), `show_date` (3), `show_phone` (3), `show_rating` (3), `submit_text` (15), `testimonials` (2)
- **tx_apicore_token** — 1 column(s): `be_user_uid`; index(es): `be_user_uid`
  - held values: `be_user_uid` (2)
- **tx_blog_domain_model_author** — 4 column(s): `t3ver_oid`, `t3ver_stage`, `t3ver_state`, `t3ver_wsid`; index(es): `t3ver_oid`
- **tx_blog_domain_model_tag** — 4 column(s): `t3ver_oid`, `t3ver_stage`, `t3ver_state`, `t3ver_wsid`; index(es): `t3ver_oid`
- **tx_docx_editor_session** — 1 column(s): `deleted`

The `tt_content` values that were dropped belong to columns of elements that were renamed or removed;
no template, TCA or Content Block reads the unprefixed names any more (the hits for `submit_text` and
`testimonials` in Desiderio are keys of seed data, which writes into the prefixed Content Block columns).
`tx_apicore_token.be_user_uid` held the backend user of the two API tokens; sg-apicore no longer has that
column in its SQL, TCA or code.

## Kept, and why

| What | Why |
|---|---|
| `tx_nrvault_*` (audit log 5,178 rows, secrets) | hash chain and credentials (protected; not one row touched — the audit log grew meanwhile through other processes) |
| `sys_history` (0 rows), `sys_log` (0 rows) | protected; the cleanup writes neither: `QuietDataHandler` replaces the history store with one that writes nothing, logging is off |
| `sys_registry`, `sys_template` | protected. The two deleted `sys_template` rows ("TPL form probe (throwaway)") and their deleted pages 2434 and 2435 stay: removing the page would take the TypoScript record with it |
| 44 Powermail mails, 276 answers | only the one deleted mail (uid 46) and its four deleted answers went |
| 6 live backend users, 3 live groups | only deleted ones went |
| workspaces 1 "Staging", 4 "AI Review Test", 20 "Typewright Tests" | live; versions in 1: `stats_stats` 12, `desiderio_icon_card_link` 1, `feature_checklist_items` 1; in 4: `tt_content` 15, `content_grid_items` 6, `sys_file_reference` 6, `feature_stats_items` 4, `accordion_items` 3, `webcon_templates_fact` 3, `tx_news_domain_model_news` 1 |
| 19 workspace versions whose parent is not live (`stats_stats` 12, `sys_file_reference` 5, two more) | versions belong to their workspace; the orphan passes report them and leave them |
| `tx_abilities_trace` (35,193 rows) | nothing is older than 30 days (oldest 2026-11-07) |
| `tt_content.l18n_diffsource` | see "Surprises" |

## Surprises and deviations from the concept

1. **`sys_history` would have grown by one row per removed record.** The core's `cleanup:deletedrecords`
   calls `DataHandler::deleteAction()`, which writes a "delete" history entry for every record (and a `sys_log`
   row). Run as is, it would have added some 20,000 rows to a table the concept protects. The command therefore
   uses the same DataHandler delete path in a subclass that writes no history (`QuietDataHandler`) with logging
   off, instead of calling the core command; success is checked by looking for the row afterwards.
2. **`cleanup:missingrelations` is not applied.** It rewrites relation fields of live records (among them
   `tx_powermail_domain_model_answer.field`, a protected table) instead of removing data. Step f runs it as
   `--dry-run` for information: 103 references to non-existing records remain, 27 to offline versions.
3. **`cleanup:versions` is not used.** Its fix for versions of a vanished workspace sets them to live
   (`t3ver_wsid = 0`); step c discards them instead. There were none.
4. **Translations survive their original.** A reseed soft-deletes the default-language page and leaves its
   translations live; `cleanup:deletedrecords` removes the page but not them. 25 live page translations of old
   Jev demo pages (with the same slugs as the current ones) were left behind by the first run; step b now
   removes translations whose original is gone. The first execute was restored from the snapshot and rerun.
5. **The orphan pass met workspace versions.** In the first execute, DataHandler refused to remove 19 versions
   in workspaces 1 and 4 whose parent is not live, correctly. The pass now leaves versions alone. Snapshot
   restored, command fixed, rerun.
6. **Dropping columns broke the rest of the run.** TYPO3 caches the column list of every table (runtime cache
   and `database_schema`); the reference-index rebuild in the same process then queried the dropped
   `pages.tx_skillflow_skills`. Step d now flushes both caches. Third run from the snapshot.
7. **`tt_content` is big because of `l18n_diffsource`, not because of its columns.** Of 184 MB, 99.8 MB are the
   serialized "original at translation time" snapshot TYPO3 keeps per translated record, with all 726 (before:
   945) columns in it. Dropping 219 columns saved 9 MB. The concept did not promise a number; this is it.
8. **MariaDB drops columns in place.** `ALTER TABLE … DROP COLUMN` keeps the space until the table is rebuilt;
   the first version optimised only tables that lost rows. Step f now also rebuilds every table step d
   altered. For this run the nine altered tables were optimised by hand once (`OPTIMIZE TABLE tt_content, pages,
   sys_workspace, sys_workspace_stage, compliance_badges_items, tx_apicore_token, tx_blog_domain_model_author,
   tx_blog_domain_model_tag, tx_docx_editor_session`) — no row was changed by hand.
9. **The full reference index takes 18 minutes** (and the `--check` mode as long): `tt_content` carries about
   400 inline columns of Content Blocks, and the index resolves every one for every record. A dry run therefore
   counts stale index rows with SQL instead. `lab-update` uses `--quick-refindex`: DataHandler maintains the
   index while it deletes, and the rows of records removed by SQL are deleted by SQL.
10. **5,836 processed-file records pointed to files that are no longer on disk.** `fileadmin/_processed_` held 71
    files after the Mutagen volume was recreated today. Only the records were removed (`cleanup:localprocessedfiles`
    record semantics through its service); TYPO3 creates them again on demand. No file was deleted.
11. **The concept's numbers had moved a little**: `sys_refindex` 94,338 (not 92,907), `tx_abilities_trace` 35,193,
    25 locked records, 532 tables as stated. Soft-deleted rows: 23,464 in 73 tables, of which 70 TCA tables.

## Checks

| Check | Result |
|---|---|
| `ddev snapshot --name pre-db-cleanup-2026-12-04` | created and listed (42.8 MB); restored twice (findings 5 and 6) |
| two dry runs before `--execute` | identical output (checked with the command before the translation step was added; the final version ran one dry run before its `--execute`) |
| `--execute` | exit 0, no problem reported |
| dry run after `--execute` | **"Nothing left to do."** in all six steps (`var/db-cleanup/2026-12-04-3-dry-run-after.md`) |
| `ddev lab-db-cleanup --step=a,b,f` and `--execute --no-snapshot --step=… --quick-refindex` | both ran; nothing to do |
| `/`, `/features`, `/typo3/` (and `/de/`, `/zh/`, `/hu/`, `/desiderio-powermail-lab`, `/blog`) | 200 |
| `upgrade:list` | "No wizards available." |
| PHPStan (level 8, `runTests.sh -s phpstan`) | no errors |
| unit tests (`runTests.sh -s unit`) | 431 tests, 1 failure: `AddressIconTest::testOverridePreservesPluginMetadataAndUnrelatedContentTypes`, caused by the uncommitted Typewright CType in `Configuration/TCA/Overrides/tt_content.php` (not this package). The 15 new tests pass |
| Playwright `frontend.spec.js`, `powermail.spec.js` (Powermail and Jev conditions) | 20 passed |
| Playwright full suite | 121 passed, 5 skipped, 26 failed: `stage-wall` and `home-proposal-switch` (the local root page never got `sitepackage:home:stage-wall`; its last change is from 3 Oct, before that command existed), `usability-slogans` (the 1-second placeholder MP4s, duration 1 s instead of > 290 s). None of them depends on the cleanup |
| `Build/Scripts/check-powermail-server-errors.php` | **skipped**: it only accepts the production URL (`typo3-lab.webconsulting.at`) and Basic Auth credentials |
| `ddev check-powermail` | **not run**: it reinstalls Composer packages, which this package must not do |
| `lab-update` followed by the cleanup | **not run** (instruction: do not run lab-update) |

## Running it on production

Not done; needs an explicit go (concept D4, Q6).

1. Dump the database first (Coolify backup or `mysqldump --single-transaction`), and keep it until the site has
   been checked. The schema step drops tables and columns; only the dump brings them back.
2. Deploy the branch, run `vendor/bin/typo3 cache:flush`, then the dry run with a report and read it,
   especially section d (the drop list must match the installed extensions of production, which may differ
   from the lab's):
   `vendor/bin/typo3 sitepackage:db:cleanup --report=var/db-cleanup/prod-dry-run.md`
3. `vendor/bin/typo3 sitepackage:db:cleanup --execute --report=var/db-cleanup/prod-execute.md`, then
   `vendor/bin/typo3 cache:flush`. Without a full reference-index rebuild (`--quick-refindex`) about 1–2 minutes
   for the size of the local database; with it add about 20 minutes. The site stays online; DataHandler deletes
   row by row, `OPTIMIZE TABLE` locks each table for seconds (`tt_content` about a second here).
4. Run the dry run again: it must report nothing left to do. Check `/`, `/typo3/`, a Powermail form.

Production may hold real Powermail mails, live sessions, editors' record locks and workspaces that the lab
does not have: mails and answers are protected, sessions and locks go only once expired (2 h for locks,
`BE.sessionTimeout`, at least 24 h for FE sessions), live workspaces are kept.

## Open points

- `tt_content.l18n_diffsource` (99.8 MB locally) could be emptied for translations whose original has not
  changed, or the translation memory seeding could write it smaller. Not part of this request; needs a decision.
- `cleanup:missingrelations` still finds 103 references to non-existing records in live data (fields that name
  a missing uid). Fixing them means rewriting live content; left as it is.
- The full suite's stage-wall tests expect `sitepackage:home:stage-wall` to have run on the local database.
- If the schema step should also run after a reseed, add `--step=schema` to `lab-update`; today it is
  manual on purpose.

## Addendum by the planning thread (2026-12-04, evening): versions flagged deleted, and today's test records

**The one problem every run reported is fixed.** Since WP2's `lab-update`, each run ended with "DataHandler left 1 of
… `tx_news_domain_model_news` row(s) in place: 4183" and exit status 1 (also inside `lab-update`). Row 4183 was a
version in workspace 4 ("AI Review Test"), flagged deleted, whose live record and translation parent no longer
existed. The core cannot remove such a row from live: `DataHandler::deleteAction()` hands a version to `discard()`,
which returns at once when the user is in live, and a delete from inside the workspace would delete the live record
the version stands for.

- `QuietDataHandler::discardVersion()` enters the version's workspace for the one call
  (`BackendUserAuthentication::setTemporaryWorkspace`, nothing is saved to the user) and discards the row.
- `DatabaseCleanupCommand::deleteWithDataHandler()` uses it for every row with `t3ver_wsid <> 0` and the delete
  path for the rest. That also covers step c (versions of deleted workspaces), which went through the same delete
  path and could not have worked; the lab has no such versions, so that part is unproven.
- A version whose workspace cannot be entered (it no longer exists) stays and is reported as before.

Run on the lab (`ddev lab-db-cleanup --execute --step=deleted`, snapshots `db-cleanup-20261204-194830` and
`db-cleanup-20261204-195104`):

| | before | after |
|---|---|---|
| Soft-deleted Form Studio test forms of today (16 forms with pages, fields, rule containers, conditions, rules) | 179 rows | 0 |
| `tx_news_domain_model_news` 4183 | in place, exit status 1 | discarded, exit status 0 |
| `tx_news_domain_model_news`: rows / versions / flagged deleted | 150 / 1 / 1 | 149 / 0 / 0 |
| Full dry run afterwards | | a 0, b 0, c 0, d 0, e 1 (one `sys_lockedrecords` row), f 0 |

PHPStan on the changed files: no errors. `CleanupPlannerTest` and the cleanup's unit tests: 15 tests, 67 assertions, OK.
The command itself has no automated test for this path; it was proven on the row above.

**For the owner: `sys_history` is 146 MB again.** The table was empty this morning. Today's reseed inside
`lab-update` wrote 28,114 rows (127 MB) as backend user 2; the cleanup protects `sys_history` by design (it is the
editors' undo history). `tt_content` is 184 MB, most of it `l18n_diffsource` (open question from section 8). Together
they are two thirds of the 476 MB. Whether the seeders should write no history, or the cleanup may drop history rows
of the seeder's user, is a decision; nothing was changed.

