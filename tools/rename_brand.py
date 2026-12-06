#!/usr/bin/env python3
"""
Brand rename: Moothold -> Moothold
Mechanical rename across the entire codebase.
Run once per repo (forum and extensions).
"""
import os
import re
import subprocess
import sys
from pathlib import Path

REPO_ROOT = Path(__file__).parent.parent

# Mapping of old -> new (case-preserving patterns)
REPLACEMENTS = [
    # Proper nouns / Brand names
    ('Moothold', 'Moothold'),
    ('moothold', 'moothold'),
    ('MOOTHOLD', 'MOOTHOLD'),
    # Specific technical terms
    ('moothold_lang', 'moothold_lang'),
    ('moothold_design', 'moothold_design'),
    ('MOOTHOLD_EXTENSIONS_ROOT', 'MOOTHOLD_EXTENSIONS_ROOT'),
    ('Moothold.', 'Moothold.'),  # JS global
    ('moothold/', 'moothold/'),     # extension ids
    ('MOOTHOLD/', 'MOOTHOLD/'),     # extension ids uppercase
    # URLs
    ('syntax-xxx.github.io/moothold-extensions', 'syntax-xxx.github.io/moothold-extensions'),
    ('syntax-xxx.github.io/moothold', 'syntax-xxx.github.io/moothold'),
    ('github.com/Syntax-XXX/moothold', 'github.com/Syntax-XXX/moothold'),
    # Cookie names
    ('moothold_csrf', 'moothold_csrf'),
    ('moothold_session', 'moothold_session'),
    ('moothold_remember', 'moothold_remember'),
    # Config keys
    ('moothold_', 'moothold_'),
]

# Files/directories to skip
SKIP_DIRS = {'.git', 'vendor', 'gbdb_framework', 'node_modules', '__pycache__', '.venv', 'dist', 'build'}
SKIP_FILES = {'.lock', '.log', '.pid', '.sqlite', '.db'}
SKIP_EXTS = {'.woff2', '.woff', '.ttf', '.eot', '.otf', '.png', '.jpg', '.jpeg', '.gif', '.webp', '.ico', '.svg', '.zip', '.gz', '.tar', '.phar'}

# Files that CAN be changed (exceptions to the "don't edit tests" rule)
ALLOWED_TEST_FILES = {
    'tests/acceptance/acceptance.py',
    'tests/acceptance/acceptance_forum.py',
    'tests/acceptance/acceptance_platform.py',
    'tests/acceptance/css_bypass_check.py',
    'tests/acceptance/mock_oidc.py',
}


def should_skip(path: Path) -> bool:
    """Check if path should be skipped."""
    # Skip directories
    for part in path.parts:
        if part in SKIP_DIRS:
            return True
    # Skip binary files by extension
    if path.suffix.lower() in SKIP_EXTS:
        return True
    # Skip files with certain names
    if path.name.endswith(tuple(SKIP_FILES)):
        return True
    return False


def is_text_file(path: Path) -> bool:
    """Check if file is likely text."""
    try:
        with open(path, 'rb') as f:
            chunk = f.read(512)
            if b'\x00' in chunk:
                return False
        return True
    except Exception:
        return False


def apply_replacements(content: str) -> str:
    """Apply all replacements to content."""
    for old, new in REPLACEMENTS:
        content = content.replace(old, new)
    return content


def process_file(path: Path, dry_run: bool = False) -> bool:
    """Process a single file. Returns True if changed."""
    if not is_text_file(path):
        return False
    
    try:
        original = path.read_text(encoding='utf-8')
    except UnicodeDecodeError:
        return False
    
    modified = apply_replacements(original)
    
    if modified != original:
        if not dry_run:
            path.write_text(modified, encoding='utf-8')
        return True
    return False


def git_mv_files(repo_root: Path, dry_run: bool = False) -> list:
    """Rename files/directories using git mv."""
    renamed = []
    
    # Find all files/dirs containing 'moothold' in their name
    for path in repo_root.rglob('*moothold*'):
        if should_skip(path):
            continue
        if not path.exists():
            continue
        
        # Compute new name
        new_name = path.name
        for old, new in REPLACEMENTS:
            new_name = new_name.replace(old, new)
        
        if new_name != path.name:
            new_path = path.parent / new_name
            if not dry_run:
                try:
                    subprocess.run(['git', 'mv', str(path.relative_to(repo_root)), str(new_path.relative_to(repo_root))], 
                                   cwd=repo_root, check=True, capture_output=True)
                    renamed.append((str(path), str(new_path)))
                except subprocess.CalledProcessError as e:
                    print(f"  WARNING: git mv failed for {path}: {e.stderr.decode()}")
            else:
                renamed.append((str(path), str(new_path)))
    
    return renamed


def main():
    import argparse
    parser = argparse.ArgumentParser(description='Rename Moothold -> Moothold')
    parser.add_argument('--dry-run', action='store_true', help='Show what would be changed')
    parser.add_argument('--repo', choices=['forum', 'extensions'], default='forum', help='Which repo to process')
    args = parser.parse_args()
    
    if args.repo == 'extensions':
        repo_root = REPO_ROOT.parent / 'moothold-extensions'
        if not repo_root.exists():
            repo_root = REPO_ROOT.parent / 'moothold-extensions'
    else:
        repo_root = REPO_ROOT
    
    print(f"Processing repository: {repo_root}")
    print(f"Dry run: {args.dry_run}")
    print()
    
    # Step 1: Rename files/directories with git mv
    print("=== Step 1: Renaming files/directories ===")
    renamed = git_mv_files(repo_root, args.dry_run)
    if renamed:
        for old, new in renamed:
            print(f"  {old} -> {new}")
    else:
        print("  No files/directories to rename")
    print()
    
    # Step 2: Text replacement in files
    print("=== Step 2: Text replacement in files ===")
    changed_files = []
    for path in repo_root.rglob('*'):
        if not path.is_file():
            continue
        if should_skip(path):
            continue
        
        # Check if this is an allowed test file
        rel_path = path.relative_to(repo_root)
        is_allowed_test = str(rel_path) in ALLOWED_TEST_FILES
        
        if path.name.endswith(('.py', '.php', '.js', '.css', '.html', '.md', '.json', '.yml', '.yaml', '.sh', '.txt', '.xml')) or is_allowed_test:
            if process_file(path, args.dry_run):
                changed_files.append(str(rel_path))
    
    if changed_files:
        for f in sorted(changed_files):
            print(f"  {f}")
    else:
        print("  No files changed")
    print()
    
    if args.dry_run:
        print("=== Dry run complete. Run without --dry-run to apply changes. ===")
    else:
        print("=== Rename complete. ===")
        print("Run: grep -ri moothold . (should only show REVIEW.md/PROGRESS.md history)")


if __name__ == '__main__':
    main()
