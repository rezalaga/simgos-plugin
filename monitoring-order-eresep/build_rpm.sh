#!/usr/bin/bash
set -euo pipefail

BASE_DIR="$(cd "$(dirname "$0")" && pwd)"
RPM_TOP="$BASE_DIR/rpmbuild"

rm -rf "$RPM_TOP"
mkdir -p "$RPM_TOP"/{BUILD,RPMS,SOURCES,SPECS,SRPMS}

cp -a "$BASE_DIR/src" "$RPM_TOP/SOURCES/"
cp -a "$BASE_DIR/simgos-plugin-monitoring-order-eresep.spec" "$RPM_TOP/SPECS/"

rpmbuild \
    --define "_topdir $RPM_TOP" \
    --define "_sourcedir $RPM_TOP/SOURCES" \
    -bb "$RPM_TOP/SPECS/simgos-plugin-monitoring-order-eresep.spec"

mkdir -p "$BASE_DIR/dist"
cp -f "$RPM_TOP/RPMS/noarch/"*.rpm "$BASE_DIR/dist/"
echo "RPM berhasil dibangun:"
ls -lh "$BASE_DIR/dist/"
