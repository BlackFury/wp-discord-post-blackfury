# Relay Platforms and phpBB Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Publish article introductions and linked featured images to phpBB, with per-destination monitoring alongside Discord.

**Architecture:** Keep the existing Discord pipeline and historical metadata. Add a provider registry, independent destination jobs and journal, and a phpBB HTTPS client. Ship a separate phpBB extension using native posting, ACLs and durable publication references.

**Tech Stack:** WordPress PHP 7.4+, phpBB 3.3.17, PHP 8.3 tests, SQLite, native HTTP, HMAC-SHA256 request authentication, Python ZIP tooling.

**Spec:** docs/superpowers/specs/2026-12-27-phpbb-publication-design.md (including approved additions).

## Global Constraints

- First forum https://blackfury.me/forums/, section Le Forum, ID 9; configurable, disabled until configured.
- Introduction 150 words by default; featured image remains remote and links to the source article.
- No changes to released v2.2.0 artifacts; prepare 2.3.0-beta.1 and phpBB connector 0.1.0.
- Preserve existing settings, migrations, notices and Discord history; importer removal remains version 2.5.
- Do not deploy or create production topics during development.
- BlackFury public maintainer credits; original attribution stays in source/provenance.

## Review Focus

- Timeout after creation: reuse the same durable reference, do not blindly post again.
- Untrusted article BBCode/image URLs: render literal source text and validate remote HTTP(S) links.
- Destination deleted/changed while queued: stop instead of redirecting delivery.
- Private/protected posts and REST metadata: prevent disclosure before enqueue and before dispatch.
- Moderation and forum ACL changes: report moderated state and enforce the posting account's permissions.

### Task 1: Registry, independent jobs and payloads

**Files:** includes/class-blackfury-relay-platforms.php; tests/platform-cases.php; tests/run.php; tests/case.php; blackfury-relay.php.
**Interfaces:** BlackFury_Relay_Platforms::providers(), destinations(), payload(WP_Post,int), enqueue(), deliver(int,string), retry(int,string); provider request($destination,$operation,$payload) returns response array or WP_Error. Jobs stored as distinct private post meta by destination UUID.
- [ ] Add failing tests for provider registry, article intro/image payload, privacy, independent destination jobs, idempotent retry, destination change and status lookup.
- [ ] Run new cases, confirm missing behavior.
- [ ] Implement registry and queue with bounded attempts, leases and provider statuses; retain Discord pipeline as its own provider adapter in monitoring.
- [ ] Run new cases and entire WordPress suite; commit.

### Task 2: Native phpBB connector

**Files:** phpbb/blackfury/relay/{composer.json,ext.php,config,migrations,controller,service,acp,adm,language}; scripts/setup_phpbb.py; tests/phpbb-integration.php.
**Interfaces:** POST app.php/blackfury-relay/v1/{check,publish,status}; canonical JSON signed with connection ID, timestamp and nonce headers; body includes publication key and payload. Returns protocol=1,status,topic_id,post_id,forum_id; no arbitrary remote URL in response is trusted by WordPress.
- [ ] Add failing integration tests against real phpBB3.3.17 for native topic creation, linked image/literal BBCode, duplicate publication, stale signature, permission denial, moderation and interrupted mapping.
- [ ] Install official pinned phpBB package in disposable SQLite environment and observe red.
- [ ] Implement ACP configuration with native CSRF protection, per-connection account/forum/source, revocation, secure request verification and durable unique reference storage.
- [ ] Run integration suite and syntax checks; commit.

### Task 3: Configuration, editors and monitoring

**Files:** includes/class-blackfury-relay-platform-admin.php; includes/class-blackfury-relay-admin.php; assets/relay-editor.js; assets/relay.css; tests/platform-cases.php.
**Interfaces:** Admin POST actions require manage_options and action nonce; password fields never echo secrets; each saved destination has independent history. Existing Discord journal also filterable by configured channel.
- [ ] Add failing admin authorization, secret preservation, editor opt-out and journal isolation tests.
- [ ] Implement destination configuration, non-posting connection check, saved preview, per-platform journal/filter/status links and retries, classic and Gutenberg exclusions.
- [ ] Run complete WordPress suite and JS syntax check; commit.

### Task 4: Packaging, CI and documentation

**Files:** scripts/build.py; tests/check_package.py; .github/workflows/ci.yml; docs/PHPBB.md; readme.txt; README.md; CHANGELOG.md; docs/VALIDATION.md.
- [ ] Extend package checks for separate WordPress and phpBB archives and preserved license attribution.
- [ ] Set beta version, build two deterministic ZIPs with SHA256, install both in disposable applications, run native upgrade check and full test suites.
- [ ] Document setup (Le Forum=9), account permissions, image behavior, monitoring, uncertainty recovery and rollback, accurate validation scope.
- [ ] Commit implementation and verification records on feature/relay-platforms-phpbb.

### Task 5: Independent review and delivery

- [ ] Fresh reviewer examines complete diff, spec and verification; fix important findings with regression tests.
- [ ] Run the final required checks and report exact outcomes.
- [ ] Deliver local ZIPs, branch and setup instructions. Publishing a new GitHub release or deploying the forum connector is a separate action.
