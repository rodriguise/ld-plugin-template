#!/usr/bin/env bash
#
# One-time setup for a plugin created from ld-plugin-template.
#
# Replaces the template's placeholder names everywhere and renames the
# placeholder files, then removes itself. Run it once, right after you
# generate a repo from the template.
#
#   bin/setup.sh "My Plugin Name" my-plugin-slug myp
#
# Arguments (all optional — you'll be prompted for any you omit):
#   1  Plugin name   Human-readable title          e.g. "Course Notes"
#   2  Slug          Lowercase, hyphenated          e.g. course-notes
#   3  Prefix        Short lowercase code prefix    e.g. cnotes
#
# The prefix is used for PHP functions/constants (cnotes_, CNOTES_),
# class names (CNOTES_), the block namespace (cnotes/…), and CSS/JS handles.

set -euo pipefail

ROOT="$( cd "$( dirname "${BASH_SOURCE[0]}" )/.." && pwd )"
cd "$ROOT"

# --- Placeholders baked into the template -----------------------------------
OLD_NAME="LD Plugin Template"
OLD_SLUG="ld-plugin-template"
OLD_PREFIX="ldpt"
OLD_UPREFIX="LDPT"

# --- Gather the new values --------------------------------------------------
NEW_NAME="${1:-}"
NEW_SLUG="${2:-}"
NEW_PREFIX="${3:-}"

if [ -z "$NEW_NAME" ]; then
	read -r -p "Plugin name (e.g. Course Notes): " NEW_NAME
fi

if [ -z "$NEW_SLUG" ]; then
	DEFAULT_SLUG="$( printf '%s' "$NEW_NAME" | tr '[:upper:]' '[:lower:]' | tr -cs 'a-z0-9' '-' | sed 's/^-//;s/-$//' )"
	read -r -p "Slug [$DEFAULT_SLUG]: " NEW_SLUG
	NEW_SLUG="${NEW_SLUG:-$DEFAULT_SLUG}"
fi

if [ -z "$NEW_PREFIX" ]; then
	DEFAULT_PREFIX="$( printf '%s' "$NEW_SLUG" | tr -cd 'a-z0-9' | cut -c1-6 )"
	read -r -p "Code prefix [$DEFAULT_PREFIX]: " NEW_PREFIX
	NEW_PREFIX="${NEW_PREFIX:-$DEFAULT_PREFIX}"
fi

NEW_UPREFIX="$( printf '%s' "$NEW_PREFIX" | tr '[:lower:]' '[:upper:]' )"

echo
echo "Renaming template:"
echo "  name   : $OLD_NAME      ->  $NEW_NAME"
echo "  slug   : $OLD_SLUG      ->  $NEW_SLUG"
echo "  prefix : $OLD_PREFIX / $OLD_UPREFIX  ->  $NEW_PREFIX / $NEW_UPREFIX"
echo
read -r -p "Proceed? [y/N] " CONFIRM
case "$CONFIRM" in
	[yY]*) ;;
	*) echo "Aborted."; exit 1 ;;
esac

# --- Replace text in files (skip VCS, deps, build output, and this script) ---
export OLD_NAME NEW_NAME OLD_SLUG NEW_SLUG OLD_UPREFIX NEW_UPREFIX OLD_PREFIX NEW_PREFIX

# Find candidate files, then rewrite each with perl for cross-platform in-place edits.
grep -rIl \
	--exclude-dir=.git \
	--exclude-dir=node_modules \
	--exclude-dir=build \
	--exclude-dir=dist \
	-e "$OLD_NAME" -e "$OLD_SLUG" -e "$OLD_UPREFIX" -e "$OLD_PREFIX" . \
	| grep -v 'bin/setup.sh' \
	| while IFS= read -r file; do
		perl -i -pe '
			s/\Q$ENV{OLD_NAME}\E/$ENV{NEW_NAME}/g;
			s/\Q$ENV{OLD_SLUG}\E/$ENV{NEW_SLUG}/g;
			s/\Q$ENV{OLD_UPREFIX}\E/$ENV{NEW_UPREFIX}/g;
			s/\Q$ENV{OLD_PREFIX}\E/$ENV{NEW_PREFIX}/g;
		' "$file"
		echo "  edited  $file"
	done

# --- Rename placeholder files -----------------------------------------------
move() {
	local from="$1" to="$2"
	[ -e "$from" ] || return 0
	if git ls-files --error-unmatch "$from" >/dev/null 2>&1; then
		git mv "$from" "$to"
	else
		mv "$from" "$to"
	fi
	echo "  renamed $from -> $to"
}

move "src/${OLD_SLUG}.php" "src/${NEW_SLUG}.php"

for f in src/includes/class-${OLD_PREFIX}-*.php; do
	[ -e "$f" ] || continue
	base="$( basename "$f" )"
	move "$f" "src/includes/${base/class-${OLD_PREFIX}-/class-${NEW_PREFIX}-}"
done

# Asset files are referenced by their renamed handles in PHP, so rename the
# files on disk to match (src/assets/**/ldpt-*.css|js).
for f in src/assets/css/${OLD_PREFIX}-*.css src/assets/js/${OLD_PREFIX}-*.js; do
	[ -e "$f" ] || continue
	dir="$( dirname "$f" )"
	base="$( basename "$f" )"
	move "$f" "${dir}/${base/${OLD_PREFIX}-/${NEW_PREFIX}-}"
done

# --- Done -------------------------------------------------------------------
echo
echo "Done. Next steps:"
echo "  1. npm install"
echo "  2. npm run build"
echo "  3. Drop LearnDash (sfwd-lms) into wp-content/plugins/ for wp-env, then: npm run env:start"
echo
echo "Removing bin/setup.sh ..."
rm -f "$ROOT/bin/setup.sh"
rmdir "$ROOT/bin" 2>/dev/null || true
