const assert = require('node:assert/strict');
const { mkdtempSync, rmSync, writeFileSync } = require('node:fs');
const { tmpdir } = require('node:os');
const { join } = require('node:path');
const { test } = require('node:test');
const tagRelease = require('./tag-release.cjs');
const { name: packageName } = require('../../composer.json');

const commit = 'a'.repeat(40);
const otherCommit = 'b'.repeat(40);
const suiteRevision = 'c'.repeat(40);
const version = '1.2.0-RC.3';
const encoder = 'longitude-one/spatial-encoder';
const encoderVersion = '1.2.0-RC.4';
const subject = 'chore(release): v' + version + ' 🎉';

for (const [scenario, blocked] of Object.entries({
  success: null,
  'coordinated success': null,
  'coordinated wrong installed reference': /evidence for the coordinated candidates/,
  'coordinated wrong installed version': /evidence for the coordinated candidates/,
  'coordinated missing selection': /evidence for the coordinated candidates/,
  'preparation failure': /Prepare the release commit/,
  'test failure': /Integration test failed/,
  interruption: /SIGTERM/,
  'missing result': /ENOENT/,
  'interrupted report': /Missing successful integration evidence/,
  'different result': /Missing successful integration evidence/,
  'candidate changed': /The candidate changed/,
})) {
  test(scenario, (context) => {
    const repository = mkdtempSync(join(tmpdir(), 'spatial-release-test-'));
    context.after(() => rmSync(repository, { recursive: true, force: true }));
    let candidate = commit;
    let validations = 0;
    const tagCommands = [];
    const coordinated = scenario.startsWith('coordinated ');
    const counterpartArgs = coordinated ? ['--with-candidate', repository, otherCommit, encoderVersion] : [];

    function run(file, args, cwd) {
      if (file === 'php') {
        const [script, source, requestedCommit, requestedVersion, evidence] = args;
        assert.equal(script, 'campaigns/release.php');
        assert.equal(source, repository);
        assert.equal(requestedCommit, commit);
        assert.equal(requestedVersion, version);
        assert.deepEqual(args.slice(5), counterpartArgs);
        validations += 1;
        switch (scenario) {
          case 'test failure':
            throw new Error('Integration test failed');
          case 'interruption':
            throw new Error('SIGTERM');
          case 'missing result':
            return '';
          case 'candidate changed':
            candidate = otherCommit;
            break;
        }
        writeFileSync(evidence, JSON.stringify({
          campaign: 'release',
          status: scenario === 'interrupted report' ? 'interrupted' : 'success',
          stage: 'complete',
          suite_revision: suiteRevision,
          validation: { suite_revision: suiteRevision },
          candidate: { package: packageName, commit: scenario === 'different result' ? otherCommit : commit, version },
          candidates: coordinated ? {
            [packageName]: { package: packageName, commit, version },
            [encoder]: scenario === 'coordinated missing selection' ? undefined
              : { package: encoder, commit: otherCommit, version: encoderVersion },
          } : undefined,
          dependencies: {
            [packageName]: { reference: commit, version },
            [encoder]: {
              reference: scenario === 'coordinated wrong installed reference' ? commit : otherCommit,
              version: scenario === 'coordinated wrong installed version' ? version : encoderVersion,
            },
          },
        }));
        return '';
      }
      assert.equal(file, 'git');
      switch (args[0]) {
        case 'clone':
          return '';
        case 'rev-parse':
          return cwd === repository ? candidate : suiteRevision;
        case 'show':
          if (args[1] === '-s') {
            return scenario === 'preparation failure' ? 'feat: candidate before preparation' : subject;
          }
          return args[1].endsWith(':README.md')
            ? 'composer require ' + packageName + ':^' + version
            : JSON.stringify({ name: packageName });
        case 'status':
          return '';
        case 'tag':
          if (args[1] !== '--list') {
            tagCommands.push(args);
          }
          return '';
        default:
          assert.fail('Unexpected Git command ' + args.join(' '));
      }
    }

    if (blocked) {
      assert.throws(() => tagRelease(repository, run, counterpartArgs), blocked);
      assert.deepEqual(tagCommands, []);
    } else {
      tagRelease(repository, run, counterpartArgs);
      assert.deepEqual(tagCommands, [['tag', '-a', version, '-m', subject, commit]]);
    }
    assert.equal(validations, scenario === 'preparation failure' ? 0 : 1);
  });
}
