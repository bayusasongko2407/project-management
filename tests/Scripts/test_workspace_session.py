"""Isolated fixture tests for the shared-workspace handoff tool. No Laravel or DB boot."""
import argparse
import contextlib
import importlib.util
import io
import json
from pathlib import Path
import shutil
import subprocess
import sys
import tempfile
import unittest

PROJECT = Path(__file__).resolve().parents[2]
spec = importlib.util.spec_from_file_location('workspace_session', PROJECT / 'scripts/workspace-session.py')
module = importlib.util.module_from_spec(spec)
spec.loader.exec_module(module)


class SessionTests(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory(prefix='eng-session-fixture-')
        self.addCleanup(self.temp.cleanup)
        self.root = Path(self.temp.name)
        for directory in ['docs/sessions', 'scripts', 'app', 'bootstrap', 'public']:
            (self.root / directory).mkdir(parents=True, exist_ok=True)
        for name in ['SESSION_NOTES', 'DEVELOPMENT_PROGRESS', 'ROADMAP_CHECKLIST']:
            (self.root / ('docs/' + name + '.md')).write_text('Labelled fixture: no application data.\n')
        (self.root / 'app/fixture.php').write_text('<?php // labelled fixture\n')
        (self.root / '.env').write_text('DB_PASSWORD=fixture-secret-do-not-copy\n')
        shutil.copyfile(PROJECT / 'scripts/update-source-manifest.py', self.root / 'scripts/update-source-manifest.py')
        shutil.copyfile(PROJECT / 'scripts/workspace-session.py', self.root / 'scripts/workspace-session.py')
        self.sessions = module.Sessions(self.root)
        self.sessions.refresh_manifest()

    def call(self, command, **kwargs):
        return self.sessions.run(argparse.Namespace(command=command, **kwargs))

    def start(self, owner='account-a'):
        return self.call('start', owner=owner, task='Labelled fixture task')['id']

    def checkpoint(self, identifier):
        return self.call('checkpoint', session=identifier, summary_file='docs/SESSION_NOTES.md')

    def finish(self, identifier, reason=None):
        return self.call('finish', session=identifier, summary_file='docs/SESSION_NOTES.md', snapshot_unavailable=reason)

    def test_second_writer_is_rejected_without_erasing_first_session(self):
        first = self.start()
        with self.assertRaises(module.SessionError): self.start('account-b')
        self.assertEqual(self.call('status', session=None)['active'], first)

    def test_checkpoint_saves_summary_checksums_and_current_file_changes(self):
        identifier = self.start()
        (self.root / 'app/fixture.php').write_text('<?php // updated fixture\n')
        (self.root / 'app/new.php').write_text('<?php // new fixture\n')
        saved = self.checkpoint(identifier)
        self.assertIn('app/fixture.php', saved['changes']['modified'])
        self.assertIn('app/new.php', saved['changes']['added'])
        payload = json.loads((self.sessions.session_path(identifier) / (saved['checkpoint'] + '.json')).read_text())
        self.assertFalse(payload['summary_is_full_conversation'])
        self.assertEqual(payload['snapshot_status'], 'pending')
        self.assertIn('progress_sha256', payload)
        self.assertNotIn('.env', payload['source_hashes'])
        for file in self.sessions.session_path(identifier).glob('*'):
            self.assertNotIn('fixture-secret-do-not-copy', file.read_text())

    def test_finish_requires_snapshot_or_explicit_unavailable_reason(self):
        identifier = self.start()
        with self.assertRaises(module.SessionError): self.finish(identifier)
        self.assertEqual(self.sessions.state()['active'], identifier)
        result = self.finish(identifier, 'Share must be provided manually.')
        self.assertEqual(result['status'], 'closed_snapshot_pending')
        self.assertIsNone(self.sessions.state()['active'])
        self.assertNotEqual(self.start('account-b'), identifier)

    def test_snapshot_link_stays_private_and_can_be_attached_after_handoff(self):
        identifier = self.start()
        self.finish(identifier, 'Manual Share pending.')
        link = 'https://chatgpt.com/share/labelled-private-fixture'
        self.call('attach-snapshot', session=identifier, url=link, file=None)
        record = self.sessions.read(identifier)
        self.assertEqual(record['status'], 'closed')
        self.assertFalse(record['snapshot']['access_verified'])
        self.assertEqual(record['snapshot']['url'], link)
        for file in (self.root / 'docs').rglob('*.md'):
            self.assertNotIn(link, file.read_text())
        self.assertNotIn('workspace-sessions', (self.root / 'SOURCE_MANIFEST.sha256').read_text())

    def test_manual_export_is_copied_privately_without_claiming_verified_transcript(self):
        identifier = self.start()
        exported = self.root / 'storage/app/private/export.txt'
        exported.write_text('Labelled manual transcript fixture.\n')
        self.call('attach-snapshot', session=identifier, file=str(exported), url=None)
        record = self.sessions.read(identifier)
        copied = self.sessions.session_path(identifier) / record['snapshot']['file']
        self.assertEqual(copied.read_text(), exported.read_text())
        self.assertEqual(copied.stat().st_mode & 0o777, 0o600)
        self.assertFalse(record['snapshot']['content_verified'])
        self.assertEqual(self.finish(identifier)['status'], 'closed')

    def test_invalid_url_and_secret_file_are_rejected(self):
        identifier = self.start()
        for url in ['http://chatgpt.com/share/fixture', 'https://example.com/share/fixture', 'https://chatgpt.com/share/fixture?token=fixture']:
            with self.assertRaises(module.SessionError): self.call('attach-snapshot', session=identifier, url=url, file=None)
        with self.assertRaises(module.SessionError): self.call('attach-snapshot', session=identifier, url=None, file=str(self.root / '.env'))
        exported = self.root / 'docs/export.md'
        exported.write_text('Labelled export must not enter source package')
        with self.assertRaises(module.SessionError): self.call('attach-snapshot', session=identifier, url=None, file=str(exported))

    def test_recovery_needs_stopped_ack_and_keeps_source(self):
        identifier = self.start()
        with self.assertRaises(module.SessionError):
            self.call('recover', session=identifier, reason='Interrupted fixture', previous_session_stopped=False)
        result = self.call('recover', session=identifier, reason='Interrupted fixture', previous_session_stopped=True)
        self.assertEqual(result['status'], 'interrupted')
        self.assertTrue((self.root / 'app/fixture.php').exists())
        self.assertTrue(self.sessions.read(identifier)['checkpoint'])
        self.assertIsNone(self.sessions.state()['active'])

    def test_wrong_session_and_path_traversal_are_rejected(self):
        identifier = self.start()
        with self.assertRaises(module.SessionError): self.checkpoint('../fixture')
        with self.assertRaises(module.SessionError): self.sessions.read('../../.env')
        with self.assertRaises(module.SessionError): self.call('checkpoint', session=identifier, summary_file='.env')

    def test_failed_checkpoint_does_not_release_active_writer(self):
        identifier = self.start()
        def fail(): raise OSError('Labelled fixture failure')
        self.sessions.refresh_manifest = fail
        with self.assertRaises(OSError): self.finish(identifier, 'Share unavailable in fixture')
        self.assertEqual(self.sessions.state()['active'], identifier)
        self.assertEqual(self.sessions.read(identifier)['status'], 'active')

    def test_manifest_is_valid_after_checkpoint(self):
        identifier = self.start()
        self.checkpoint(identifier)
        check = subprocess.run(['sha256sum', '--check', '--quiet', 'SOURCE_MANIFEST.sha256'], cwd=self.root, capture_output=True)
        self.assertEqual(check.returncode, 0)

    def test_concurrent_processes_allow_only_one_writer(self):
        processes = [subprocess.Popen([sys.executable, str(self.root / 'scripts/workspace-session.py'), 'start', '--owner', owner, '--task', 'Concurrent labelled fixture'], stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True) for owner in ['account-a', 'account-b']]
        results = [process.communicate(timeout=15) for process in processes]
        self.assertEqual(sorted(process.returncode for process in processes), [0, 1])
        self.assertIsNotNone(self.sessions.state()['active'])

    def test_custom_curated_summary_is_used_in_public_handoff(self):
        identifier = self.start()
        (self.root / 'docs/custom.md').write_text('Different labelled handoff context.')
        self.call('checkpoint', session=identifier, summary_file='docs/custom.md')
        self.assertIn('Different labelled handoff context.', (self.root / 'docs/SESSION_HANDOFF.md').read_text())

    def test_tampered_export_prevents_finish(self):
        identifier = self.start()
        source = self.root / 'storage/app/private/export.md'
        source.write_text('Labelled original fixture')
        self.call('attach-snapshot', session=identifier, file=str(source), url=None)
        artifact = self.sessions.session_path(identifier) / self.sessions.read(identifier)['snapshot']['file']
        artifact.write_text('Changed fixture')
        with self.assertRaises(module.SessionError): self.finish(identifier)
        self.assertEqual(self.sessions.state()['active'], identifier)

    def test_manifest_excludes_python_cache_and_private_session_artifacts(self):
        (self.root / 'scripts/__pycache__').mkdir()
        (self.root / 'scripts/__pycache__/fixture.pyc').write_bytes(b'labelled compiled fixture')
        identifier = self.start()
        self.checkpoint(identifier)
        manifest = (self.root / 'SOURCE_MANIFEST.sha256').read_text()
        self.assertNotIn('__pycache__', manifest)
        self.assertNotIn('workspace-sessions', manifest)
        self.assertNotIn('  .env\n', manifest)

    def test_cli_uses_test_root_only_when_called_in_process_by_tests(self):
        output = io.StringIO()
        with contextlib.redirect_stdout(output):
            self.assertEqual(module.main(['status'], root=self.root), 0)
        self.assertIsNone(json.loads(output.getvalue())['active'])


if __name__ == '__main__':
    unittest.main()
