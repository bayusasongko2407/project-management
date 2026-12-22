from pathlib import Path
import hashlib
root=Path(__file__).resolve().parent.parent
paths=[]
root_names=['.editorconfig','.env.example','.gitattributes','.gitignore','AGENTS.md','CLAUDE.md','GEMINI.md','SKILL.md','README.md','README-SOURCE.md','README.specification.md','README.upstream.md','CHANGELOG.md','VALIDATION.md','artisan','chisel.php','chisel-paths.php','components.json','composer.json','composer.lock','package.json','package-lock.json','phpstan.neon','phpunit.xml','pint.json','pnpm-workspace.yaml','tsconfig.json','vite.config.ts','vite.config.js']
for name in root_names:
 p=root/name
 if p.is_file(): paths.append(p)
for directory in ['app','config','database','resources','routes','tests','docs','scripts','spec','specification','.github']:
 for p in (root/directory).rglob('*'):
  if not p.is_file() or p.is_symlink(): continue
  rel=p.relative_to(root)
  if any(x in rel.parts for x in ['node_modules','vendor','.git','cache','__pycache__']): continue
  if p.name.startswith('.env') or p.suffix in ['.sqlite','.sqlite3','.db','.log','.pem','.key','.pyc','.pyo']: continue
  if rel.parts[:3] in [('resources','js','actions'),('resources','js','routes'),('resources','js','wayfinder')]: continue
  paths.append(p)
for directory in ['bootstrap','public']:
 for p in (root/directory).iterdir():
  if p.is_file() and not p.is_symlink() and p.name!='hot': paths.append(p)
paths=sorted(set(paths),key=lambda p:str(p.relative_to(root)))
with (root/'SOURCE_MANIFEST.sha256').open('w') as f:
 for p in paths: f.write(hashlib.sha256(p.read_bytes()).hexdigest()+'  '+str(p.relative_to(root))+'\n')
print(f'Manifest: {len(paths)} source files; secrets, runtime, dependencies and archive excluded.')
