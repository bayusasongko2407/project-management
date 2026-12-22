#!/usr/bin/env python3
"""Cooperative single-writer handoff. Never connects to GPT, databases or Git."""
import argparse
import contextlib
import copy
import datetime as dt
import fcntl
import hashlib
import json
import os
from pathlib import Path
import re
import shutil
import subprocess
import sys
import uuid
from urllib.parse import urlsplit

ROOT = Path(__file__).resolve().parent.parent
ROOT_FILES = set('.editorconfig .env.example .gitattributes .gitignore AGENTS.md CLAUDE.md GEMINI.md SKILL.md README.md README-SOURCE.md README.specification.md README.upstream.md CHANGELOG.md VALIDATION.md artisan chisel.php chisel-paths.php components.json composer.json composer.lock package.json package-lock.json phpstan.neon phpunit.xml pint.json pnpm-workspace.yaml tsconfig.json vite.config.ts vite.config.js'.split())


class SessionError(ValueError):
    pass


def stamp():
    return dt.datetime.now(dt.timezone.utc).isoformat(timespec='seconds')


def digest(path):
    return hashlib.sha256(path.read_bytes()).hexdigest()


def atomic(path, content):
    temporary = path.with_name(path.name + '.' + uuid.uuid4().hex + '.tmp')
    try:
        with temporary.open('x', encoding='utf-8') as handle:
            os.chmod(temporary, 0o600)
            handle.write(content)
            handle.flush()
            os.fsync(handle.fileno())
        os.replace(temporary, path)
    finally:
        temporary.unlink(missing_ok=True)


class Sessions:
    def __init__(self, root):
        self.root = root.resolve()
        self.private = self.root / 'storage/app/private/workspace-sessions'
        self.private.mkdir(mode=0o700, parents=True, exist_ok=True)
        if self.private.resolve() != self.private:
            raise SessionError('Direktori sesi privat tidak boleh melewati symlink.')
        self.state_path = self.private / 'state.json'

    @contextlib.contextmanager
    def guard(self):
        descriptor = os.open(self.private / 'control.lock', os.O_CREAT | os.O_RDWR | os.O_NOFOLLOW, 0o600)
        with os.fdopen(descriptor, 'r+') as handle:
            fcntl.flock(handle, fcntl.LOCK_EX)
            yield

    def state(self):
        if self.state_path.is_symlink():
            raise SessionError('State sesi tidak boleh berupa symlink.')
        return json.loads(self.state_path.read_text()) if self.state_path.exists() else {'active': None, 'last': None}

    def save_state(self, state):
        atomic(self.state_path, json.dumps(state, indent=2) + '\n')

    def session_path(self, identifier):
        if not re.fullmatch(r'[0-9]{8}T[0-9]{6}Z-[a-f0-9]{8}', identifier):
            raise SessionError('ID sesi tidak valid.')
        path = self.private / identifier
        if path.is_symlink():
            raise SessionError('Direktori sesi tidak boleh berupa symlink.')
        return path

    def read(self, identifier):
        path = self.session_path(identifier) / 'session.json'
        if not path.is_file() or path.is_symlink():
            raise SessionError('Sesi tidak ditemukan.')
        return json.loads(path.read_text())

    def save(self, record):
        atomic(self.session_path(record['id']) / 'session.json', json.dumps(record, indent=2) + '\n')

    def source_hashes(self):
        result = {}
        manifest = self.root / 'SOURCE_MANIFEST.sha256'
        if not manifest.is_file():
            raise SessionError('Manifest source belum tersedia.')
        for line in manifest.read_text().splitlines():
            _, name = line.split('  ', 1)
            relative = Path(name)
            if relative.is_absolute() or '..' in relative.parts:
                raise SessionError('Path manifest tidak valid.')
            # Read only allowlisted package paths, never private/runtime files or environment secrets.
            allowed = relative.parts[0] in {'app', 'config', 'database', 'resources', 'routes', 'tests', 'docs', 'scripts', 'spec', 'specification', 'bootstrap', 'public', '.github'} or (len(relative.parts) == 1 and relative.name in ROOT_FILES)
            secret = relative.name.startswith('.env') and relative.name != '.env.example'
            excluded = any(part in {'storage', '.git', '.archive', 'vendor', 'node_modules', 'build', 'cache', '__pycache__'} for part in relative.parts)
            if not allowed or secret or excluded or relative.suffix in {'.pem', '.key', '.db', '.sqlite', '.sqlite3', '.log', '.pyc', '.pyo'}:
                continue
            target = self.root / relative
            if target.exists() and target.resolve() == target and not target.is_symlink():
                result[name] = digest(target)
        return result

    def summary(self, filename):
        path = (self.root / filename).resolve()
        if not path.is_relative_to(self.root / 'docs') or path.suffix not in {'.md', '.txt'} or not path.is_file():
            raise SessionError('Ringkasan harus berupa .md/.txt di docs/ workspace ini.')
        if path.stat().st_size > 65536:
            raise SessionError('Ringkasan maksimal 64 KiB; gunakan catatan singkat tanpa rahasia.')
        text = path.read_text().strip()
        if not text:
            raise SessionError('Ringkasan tidak boleh kosong.')
        return text

    def require_active(self, state, identifier):
        if state['active'] != identifier:
            raise SessionError('Sesi ini bukan pemilik aktif; periksa status sebelum mengubah workspace.')
        return self.read(identifier)

    def publish(self, state, event, record, context=None):
        """Only curated context is public. Snapshot links/exports always stay in private storage."""
        latest = self.read(state['active'] or state['last'])
        notes = self.root / 'docs/SESSION_NOTES.md'
        content = context if context is not None else (notes.read_text().strip() if notes.is_file() else 'Baca DEVELOPMENT_PROGRESS.md sebelum melanjutkan.')
        if context is None and latest.get('checkpoint'):
            saved = self.session_path(latest['id']) / (latest['checkpoint'] + '.json')
            if saved.is_file():
                content = json.loads(saved.read_text())['summary']
        text = '# Serah terima workspace Engiboard\n\n'
        text += f"Diperbarui UTC: {stamp()}\n\n"
        text += f"- Sesi: `{latest['id']}`\n- Pemilik (alias): {latest['owner']}\n- Status: {latest['status']}\n- Tugas: {latest['task']}\n"
        text += '- Penulis aktif: ' + ('ADA — akun lain harus menunggu.' if state['active'] else 'Tidak ada; sesi berikutnya boleh mulai.') + '\n'
        text += f"- Snapshot asli: {latest.get('snapshot_status', 'pending')} (akses/link privat diperiksa melalui skrip; bukan sinkronisasi sesi GPT).\n"
        text += '- Checkpoint ringkasan: ' + ('tersimpan' if latest.get('checkpoint') else 'belum dibuat pada sesi ini') + '\n\n'
        text += '## Konteks terkurasi\n\n' + content + '\n\n'
        text += 'Baca juga [progres](DEVELOPMENT_PROGRESS.md), [keputusan](DECISIONS.md), [roadmap](ROADMAP_CHECKLIST.md) dan [panduan pergantian akun](WORKSPACE_COLLABORATION.md).\n'
        atomic(self.root / 'docs/SESSION_HANDOFF.md', text)
        log = self.root / 'docs/sessions/LOG.md'
        if not log.exists():
            log.write_text('# Riwayat koordinasi sesi\n\nHanya alias/tugas terkurasi dan status; tidak berisi transkrip atau tautan privat.\n\n')
        with log.open('a') as handle:
            handle.write(f"- {stamp()} · `{record['id']}` · {event} · {record['owner']} · snapshot={record.get('snapshot_status', 'pending')}\n")

    def refresh_manifest(self):
        subprocess.run([sys.executable, str(self.root / 'scripts/update-source-manifest.py')], cwd=self.root, check=True, capture_output=True, text=True)

    def checkpoint(self, state, record, summary, event):
        directory = self.session_path(record['id'])
        checkpoint_id = uuid.uuid4().hex
        record['checkpoint'] = checkpoint_id
        record['updated_at'] = stamp()
        self.save(record)
        self.publish(state, event, record, context=summary)
        self.refresh_manifest()
        current = self.source_hashes()
        previous = record['baseline']
        changed = {'added': sorted(current.keys() - previous.keys()),
                   'modified': sorted(p for p in current.keys() & previous.keys() if current[p] != previous[p]),
                   'removed': sorted(previous.keys() - current.keys())}
        payload = {'id': checkpoint_id, 'session': record['id'], 'created_at': stamp(), 'summary': summary,
                   'summary_is_full_conversation': False, 'snapshot_status': record.get('snapshot_status', 'pending'),
                   'source_changes_since_start': changed, 'source_hashes': current,
                   'manifest_sha256': digest(self.root / 'SOURCE_MANIFEST.sha256'),
                   'progress_sha256': digest(self.root / 'docs/DEVELOPMENT_PROGRESS.md'),
                   'roadmap_sha256': digest(self.root / 'docs/ROADMAP_CHECKLIST.md')}
        atomic(directory / (checkpoint_id + '.json'), json.dumps(payload, indent=2) + '\n')
        atomic(directory / (checkpoint_id + '.md'), '# Snapshot ringkasan konteks — bukan transkrip lengkap\n\n' + summary + '\n')
        return changed

    def transition(self, state, record, summary, event, original_state, original_record):
        try:
            changed = self.checkpoint(state, record, summary, event)
            self.save_state(state)
            return changed
        except (OSError, ValueError, subprocess.CalledProcessError):
            # A failed checkpoint must not free ownership or advertise a completed handoff.
            self.save(original_record)
            self.save_state(original_state)
            self.publish(original_state, 'checkpoint-failed', original_record)
            raise

    def run(self, args):
        with self.guard():
            state = self.state()
            if args.command == 'status':
                identifier = args.session or state['active'] or state['last']
                if not identifier:
                    return {'active': None, 'message': 'Belum ada sesi tercatat.'}
                record = self.read(identifier)
                return {k: record.get(k) for k in ['id', 'owner', 'task', 'status', 'checkpoint', 'snapshot_status', 'snapshot_unavailable_reason']} | {'active': state['active']}
            if args.command == 'start':
                if state['active']:
                    raise SessionError('Workspace sedang dimiliki sesi ' + state['active'] + '. Jangan mengedit bersamaan; gunakan status.')
                identifier = dt.datetime.now(dt.timezone.utc).strftime('%Y%m%dT%H%M%SZ-') + uuid.uuid4().hex[:8]
                self.session_path(identifier).mkdir(mode=0o700)
                record = {'id': identifier, 'owner': args.owner, 'task': args.task, 'status': 'active', 'started_at': stamp(), 'baseline': self.source_hashes(), 'snapshot_status': 'pending'}
                self.save(record)
                state['active'] = identifier
                self.save_state(state)
                self.publish(state, 'start', record)
                self.refresh_manifest()
                return {'id': identifier, 'status': 'active', 'snapshot_status': 'pending', 'message': 'Baca handoff/progres; gunakan ID ini untuk checkpoint dan finish.'}
            if args.command == 'attach-snapshot':
                record = self.read(args.session)
                if args.url:
                    url = urlsplit(args.url)
                    if url.scheme != 'https' or url.hostname != 'chatgpt.com' or url.username or url.password or url.query or url.fragment or url.path in {'', '/'}:
                        raise SessionError('Gunakan tautan Share HTTPS chatgpt.com tanpa query/credential; tautan disimpan privat, akses tidak diverifikasi.')
                    artifact = {'kind': 'share_link', 'url': args.url, 'access_verified': False}
                else:
                    source = Path(args.file).resolve()
                    if source.is_relative_to(self.root) and not source.is_relative_to(self.root / 'storage/app/private'):
                        raise SessionError('Ekspor asli harus berada di lokasi privat atau /tmp, bukan docs/source package.')
                    if source.suffix.lower() not in {'.md', '.txt', '.json'} or source.name.startswith('.env') or not source.is_file() or source.stat().st_size > 10 * 1024 * 1024:
                        raise SessionError('Ekspor percakapan harus .md/.txt/.json maksimal 10 MiB, bukan environment/kredensial.')
                    target = self.session_path(record['id']) / ('conversation-export-' + uuid.uuid4().hex + source.suffix)
                    shutil.copyfile(source, target)
                    os.chmod(target, 0o600)
                    artifact = {'kind': 'manual_export', 'file': target.name, 'sha256': digest(target), 'content_verified': False}
                artifact['attached_at'] = stamp()
                record['snapshot'] = artifact
                record['snapshot_status'] = 'attached_not_verified'
                if record['status'] == 'closed_snapshot_pending':
                    record['status'] = 'closed'
                self.save(record)
                self.publish(state, 'attach-snapshot', record)
                self.refresh_manifest()
                return {'id': record['id'], 'snapshot_status': record['snapshot_status'], 'message': 'Snapshot tersimpan privat; ketersediaan/isi diperiksa manual, bukan sesi aktif bersama.'}
            record = self.require_active(state, args.session)
            original_record, original_state = copy.deepcopy(record), copy.deepcopy(state)
            if args.command == 'recover':
                if not args.previous_session_stopped:
                    raise SessionError('Pastikan sesi lama telah berhenti lalu sertakan --previous-session-stopped. Tidak ada expiry otomatis.')
                record['status'] = 'interrupted'
                record['interruption_reason'] = args.reason
                state['active'] = None
                state['last'] = record['id']
                changes = self.transition(state, record, 'Sesi terputus. ' + args.reason + '\nPeriksa source dan proses terminal; hasil tes tidak diasumsikan.', 'recover', original_state, original_record)
                return {'id': record['id'], 'status': 'interrupted', 'changes': changes}
            summary = self.summary(args.summary_file)
            if args.command == 'finish':
                snapshot = record.get('snapshot', {})
                if snapshot.get('kind') == 'manual_export':
                    export = self.session_path(record['id']) / snapshot['file']
                    if export.parent != self.session_path(record['id']) or export.is_symlink() or not export.is_file() or digest(export) != snapshot['sha256']:
                        raise SessionError('Ekspor snapshot hilang/berubah; lampirkan ulang sebelum serah terima.')
                if not record.get('snapshot') and not args.snapshot_unavailable:
                    raise SessionError('Lampirkan snapshot asli dahulu, atau catat --snapshot-unavailable ALASAN secara eksplisit. Ringkasan bukan transkrip penuh.')
                record['status'] = 'closed' if record.get('snapshot') else 'closed_snapshot_pending'
                record['closed_at'] = stamp()
                if not record.get('snapshot'):
                    record['snapshot_unavailable_reason'] = args.snapshot_unavailable
                state['active'] = None
                state['last'] = record['id']
            changes = self.transition(state, record, summary, args.command, original_state, original_record)
            return {'id': record['id'], 'status': record['status'], 'snapshot_status': record['snapshot_status'], 'checkpoint': record['checkpoint'], 'changes': changes}


def nonempty(value):
    if not value.strip() or len(value) > 300 or any(ord(char) < 32 for char in value):
        raise argparse.ArgumentTypeError('Gunakan teks singkat tanpa newline/rahasia (maksimal 300 karakter).')
    return value.strip()


def alias(value):
    if not re.fullmatch(r'[A-Za-z0-9._-]{1,40}', value):
        raise argparse.ArgumentTypeError('Alias hanya huruf/angka/titik/underscore/dash, maksimal 40 karakter; jangan gunakan email.')
    return value


def main(argv=None, root=ROOT):
    parser = argparse.ArgumentParser(description=__doc__)
    commands = parser.add_subparsers(dest='command', required=True)
    start = commands.add_parser('start')
    start.add_argument('--owner', required=True, type=alias, help='Alias akun, bukan email/password.')
    start.add_argument('--task', required=True, type=nonempty)
    status = commands.add_parser('status')
    status.add_argument('--session')
    for command in ['checkpoint', 'finish']:
        item = commands.add_parser(command)
        item.add_argument('--session', required=True)
        item.add_argument('--summary-file', required=True)
        if command == 'finish':
            item.add_argument('--snapshot-unavailable', type=nonempty)
    attach = commands.add_parser('attach-snapshot')
    attach.add_argument('--session', required=True)
    source = attach.add_mutually_exclusive_group(required=True)
    source.add_argument('--url')
    source.add_argument('--file')
    recover = commands.add_parser('recover')
    recover.add_argument('--session', required=True)
    recover.add_argument('--reason', required=True, type=nonempty)
    recover.add_argument('--previous-session-stopped', action='store_true')
    args = parser.parse_args(argv)
    try:
        result = Sessions(root).run(args)
        print(json.dumps(result, ensure_ascii=False, indent=2))
        return 0
    except SessionError as error:
        print(str(error), file=sys.stderr)
        return 1
    except (ValueError, OSError, KeyError, json.JSONDecodeError, subprocess.CalledProcessError):
        # Errors never include source content, a Share URL, exported messages or credentials.
        print('Operasi sesi ditolak/gagal. Periksa pemilik aktif, ID, argumen, snapshot dan izin berkas; lihat panduan workspace.', file=sys.stderr)
        return 1


if __name__ == '__main__':
    raise SystemExit(main())
