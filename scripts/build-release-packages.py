#!/usr/bin/env python3
"""Build independently installable WordPress packages for an automated release."""
import argparse
import re
import shutil
import tempfile
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent


def replace_once(text, pattern, replacement, label):
    updated, count = re.subn(pattern, replacement, text, count=1, flags=re.MULTILINE)
    if count != 1:
        raise ValueError('Missing ' + label)
    return updated


def build(output, run_number, run_attempt):
    theme_style = (ROOT / 'style.css').read_text()
    plugin_main = (ROOT / 'aqara-partner-resources/aqara-partner-resources.php').read_text()
    theme_match = re.search(r'^Version:\s*(\d+\.\d+\.\d+)\s*$', theme_style, re.MULTILINE)
    plugin_match = re.search(r'^ \* Version:\s*(\d+\.\d+\.\d+)\s*$', plugin_main, re.MULTILINE)
    if not theme_match or not plugin_match:
        raise ValueError('Expected three-part base versions in both headers')
    base_theme, base_plugin = theme_match.group(1), plugin_match.group(1)
    if not re.search(r"^define\( 'APR_VERSION', '" + re.escape(base_plugin) + r"' \);$", plugin_main, re.MULTILINE):
        raise ValueError('APR_VERSION must match the plugin header')
    suffix = '.{}.{}'.format(run_number, run_attempt)
    theme_version, plugin_version = base_theme + suffix, base_plugin + suffix
    output.mkdir(parents=True, exist_ok=True)
    with tempfile.TemporaryDirectory() as temp:
        temp = Path(temp)
        theme = temp / 'aqara-trade-theme'
        theme.mkdir()
        for file in list(ROOT.glob('*.php')) + [ROOT / 'style.css', ROOT / 'readme.txt']:
            shutil.copy2(file, theme / file.name)
        for directory in ('inc', 'assets'):
            shutil.copytree(ROOT / directory, theme / directory)
        (theme / 'style.css').write_text(replace_once(theme_style, r'^Version:\s*\d+\.\d+\.\d+\s*$', 'Version: ' + theme_version, 'theme version'))
        plugin = temp / 'aqara-partner-resources'
        shutil.copytree(ROOT / 'aqara-partner-resources', plugin)
        plugin_main = replace_once(plugin_main, r'^ \* Version:\s*\d+\.\d+\.\d+\s*$', ' * Version: ' + plugin_version, 'plugin version')
        plugin_main = replace_once(plugin_main, r"^define\( 'APR_VERSION', '[^']+' \);$", "define( 'APR_VERSION', '" + plugin_version + "' );", 'APR_VERSION')
        (plugin / 'aqara-partner-resources.php').write_text(plugin_main)
        for directory, version in ((theme, theme_version), (plugin, plugin_version)):
            with zipfile.ZipFile(output / (directory.name + '-' + version + '.zip'), 'w', zipfile.ZIP_DEFLATED) as archive:
                for file in sorted(directory.rglob('*')):
                    if file.is_file():
                        archive.write(file, file.relative_to(temp).as_posix())
    print('Built theme {} and plugin {}'.format(theme_version, plugin_version))


if __name__ == '__main__':
    parser = argparse.ArgumentParser()
    parser.add_argument('--output', type=Path, required=True)
    parser.add_argument('--run-number', type=int, required=True)
    parser.add_argument('--run-attempt', type=int, required=True)
    args = parser.parse_args()
    if args.run_number < 1 or args.run_attempt < 1:
        parser.error('run number and attempt must be positive')
    build(args.output, args.run_number, args.run_attempt)
