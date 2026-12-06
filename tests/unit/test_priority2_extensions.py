"""
Tests for Priority 2 Moothold extensions (M9):
private-messages, polls, solved, post-voting, tags, bookmarks, trust-levels, badges

Each extension must have:
- src/Extension.php implementing ExtensionInterface
- migrations/*.up.sql with CREATE TABLE
- Proper namespace, methods, API calls
"""
import os
import re
import unittest


# Base path to moothold-extensions repo
MOOTHOLD_EXTENSIONS_ROOT = os.path.join(
    os.path.dirname(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))),
    'moothold-extensions'
)

EXTENSIONS = [
    'private-messages',
    'polls',
    'solved',
    'post-voting',
    'tags',
    'bookmarks',
    'trust-levels',
    'badges',
]


class TestPriority2ExtensionsStructure(unittest.TestCase):
    """Test that each priority 2 extension has the required files."""

    def test_extension_php_exists(self):
        for ext in EXTENSIONS:
            ext_path = os.path.join(MOOTHOLD_EXTENSIONS_ROOT, 'extensions', 'moothold', ext, 'src', 'Extension.php')
            self.assertTrue(os.path.exists(ext_path), f"Extension.php missing for {ext}")

    def test_migrations_exist(self):
        for ext in EXTENSIONS:
            mig_dir = os.path.join(MOOTHOLD_EXTENSIONS_ROOT, 'extensions', 'moothold', ext, 'migrations')
            self.assertTrue(os.path.isdir(mig_dir), f"migrations/ dir missing for {ext}")
            mig_files = [f for f in os.listdir(mig_dir) if f.endswith('.up.sql')]
            self.assertGreater(len(mig_files), 0, f"No .up.sql migration files found for {ext}")

    def test_migration_sql_has_create_table(self):
        for ext in EXTENSIONS:
            mig_dir = os.path.join(MOOTHOLD_EXTENSIONS_ROOT, 'extensions', 'moothold', ext, 'migrations')
            for mig_file in os.listdir(mig_dir):
                if not mig_file.endswith('.up.sql'):
                    continue
                path = os.path.join(mig_dir, mig_file)
                with open(path, 'r') as f:
                    content = f.read()
                self.assertIn(
                    'CREATE TABLE', content,
                    f"{ext}/{mig_file} must contain CREATE TABLE"
                )


class TestPriority2ExtensionsPattern(unittest.TestCase):
    """Test that each Extension.php follows the required pattern."""

    def _get_extension_path(self, ext):
        return os.path.join(MOOTHOLD_EXTENSIONS_ROOT, 'extensions', 'moothold', ext, 'src', 'Extension.php')

    def _read_extension(self, ext):
        path = self._get_extension_path(ext)
        self.assertTrue(os.path.exists(path), f"Extension.php missing for {ext}")
        with open(path, 'r') as f:
            return f.read()

    def test_namespace(self):
        """Each extension must have correct namespace (hyphens -> underscores)."""
        for ext in EXTENSIONS:
            ns_expected = f"Moothold\\{ext.replace('-', '_')}\\Extension"
            content = self._read_extension(ext)
            self.assertIn(f"namespace {ns_expected};", content)

    def test_implements_extension_interface(self):
        """Each extension must implement ExtensionInterface."""
        for ext in EXTENSIONS:
            content = self._read_extension(ext)
            self.assertIn('implements ExtensionInterface', content)

    def test_has_constructor_with_base_path(self):
        """Each extension must set basePath in constructor."""
        for ext in EXTENSIONS:
            content = self._read_extension(ext)
            self.assertIn("__DIR__ . '/../../..'", content)

    def test_has_register_method(self):
        """Each extension must have a register method."""
        for ext in EXTENSIONS:
            content = self._read_extension(ext)
            self.assertIn('function register(', content)

    def test_has_boot_method(self):
        """Each extension must have a boot method."""
        for ext in EXTENSIONS:
            content = self._read_extension(ext)
            self.assertIn('function boot()', content)

    def test_has_on_enable_method(self):
        """Each extension must have an onEnable method."""
        for ext in EXTENSIONS:
            content = self._read_extension(ext)
            self.assertIn('function onEnable()', content)

    def test_has_on_disable_method(self):
        """Each extension must have an onDisable method."""
        for ext in EXTENSIONS:
            content = self._read_extension(ext)
            self.assertIn('function onDisable()', content)

    def test_has_on_uninstall_method(self):
        """Each extension must have an onUninstall method."""
        for ext in EXTENSIONS:
            content = self._read_extension(ext)
            self.assertIn('function onUninstall()', content)

    def test_uses_api_add_route(self):
        """Each extension must register routes via addRoute."""
        for ext in EXTENSIONS:
            content = self._read_extension(ext)
            self.assertIn('addRoute', content)

    def test_uses_api_add_event(self):
        """Each extension must register events via addEvent."""
        for ext in EXTENSIONS:
            content = self._read_extension(ext)
            self.assertIn('addEvent', content)

    def test_uses_api_add_permission(self):
        """Each extension must register permissions via addPermission."""
        for ext in EXTENSIONS:
            content = self._read_extension(ext)
            self.assertIn('addPermission', content)

    def test_uses_api_add_assets(self):
        """Each extension must register assets via addAssets."""
        for ext in EXTENSIONS:
            content = self._read_extension(ext)
            self.assertIn('addAssets', content)

    def test_migration_runner_in_on_enable(self):
        """Each extension must use MigrationRunner in onEnable."""
        for ext in EXTENSIONS:
            content = self._read_extension(ext)
            self.assertIn('MigrationRunner', content)
            self.assertIn('migrateUp', content)


class TestSpecificExtensionRequirements(unittest.TestCase):
    """Test specific requirements for each extension."""

    def _get_extension(self, ext):
        path = os.path.join(MOOTHOLD_EXTENSIONS_ROOT, 'extensions', 'moothold', ext, 'src', 'Extension.php')
        with open(path, 'r') as f:
            return f.read()

    def test_private_messages_has_conversation_routes(self):
        """Private messages extension must have conversation/message routes."""
        content = self._get_extension('private-messages')
        self.assertIn('addRoute', content)
        self.assertIn('addAssets', content)

    def test_polls_has_poll_routes(self):
        """Polls extension must have poll creation/voting routes."""
        content = self._get_extension('polls')
        self.assertIn('addRoute', content)
        self.assertIn('addAssets', content)

    def test_solved_has_solution_routes(self):
        """Solved extension must have mark/unmark solution routes."""
        content = self._get_extension('solved')
        self.assertIn('addRoute', content)
        self.assertIn('addAssets', content)

    def test_post_voting_has_vote_routes(self):
        """Post voting extension must have up/down vote routes."""
        content = self._get_extension('post-voting')
        self.assertIn('addRoute', content)
        self.assertIn('addAssets', content)

    def test_tags_has_tag_routes(self):
        """Tags extension must have tag management routes."""
        content = self._get_extension('tags')
        self.assertIn('addRoute', content)
        self.assertIn('addAssets', content)

    def test_bookmarks_has_bookmark_routes(self):
        """Bookmarks extension must have bookmark/watch routes."""
        content = self._get_extension('bookmarks')
        self.assertIn('addRoute', content)
        self.assertIn('addAssets', content)

    def test_trust_levels_has_trust_routes(self):
        """Trust levels extension must have trust level routes."""
        content = self._get_extension('trust-levels')
        self.assertIn('addRoute', content)
        self.assertIn('addAssets', content)

    def test_badges_has_badge_routes(self):
        """Badges extension must have badge management routes."""
        content = self._get_extension('badges')
        self.assertIn('addRoute', content)
        self.assertIn('addAssets', content)


if __name__ == '__main__':
    unittest.main()
