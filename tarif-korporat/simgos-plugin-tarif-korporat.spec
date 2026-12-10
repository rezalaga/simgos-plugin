Name:           simgos-plugin-tarif-korporat
Version:        1.0.0
Release:        1%{?dist}
Summary:        Plugin Grup Tarif Perusahaan & Invoice Korporat untuk SIMGoS2 (Modul 905001)
License:        Proprietary
BuildArch:      noarch

%description
Plugin independen (Zero Core Modification) untuk pengelolaan grup tarif perusahaan
dan asuransi non-BPJS/non-Umum di SIMGoS2, mencakup master grup tarif, kontrak PKS,
aturan diskon dan margin per kategori/tindakan, approval tarif, verifikasi berkas GL,
split billing ekses pasien, penerbitan batch invoice, nota kredit, pelunasan piutang,
serta laporan aging piutang dan analisa selisih tarif pada ID modul 905001-90500106.

%install
rm -rf %{buildroot}
mkdir -p %{buildroot}/var/www/html/production/webapps/application/SIMpel/packages/classic
mkdir -p %{buildroot}/var/www/html/production/webapps/webservice/config/plugins
mkdir -p %{buildroot}/var/www/html/production/webapps/webservice/plugins/tarif-korporat
mkdir -p %{buildroot}/var/www/html/production/plugins/tarif-korporat

cp -a %{_sourcedir}/src/application/SIMpel/packages/classic/tarif-korporat.js \
      %{buildroot}/var/www/html/production/webapps/application/SIMpel/packages/classic/
cp -a %{_sourcedir}/src/webservice/config/plugins/tarif-korporat.config.php \
      %{buildroot}/var/www/html/production/webapps/webservice/config/plugins/
cp -a %{_sourcedir}/src/webservice/plugins/tarif-korporat/* \
      %{buildroot}/var/www/html/production/webapps/webservice/plugins/tarif-korporat/
cp -a %{_sourcedir}/src/plugins/tarif-korporat/* \
      %{buildroot}/var/www/html/production/plugins/tarif-korporat/

%files
%defattr(-,simgos,simgos,-)
/var/www/html/production/webapps/application/SIMpel/packages/classic/tarif-korporat.js
/var/www/html/production/webapps/webservice/config/plugins/tarif-korporat.config.php
/var/www/html/production/webapps/webservice/plugins/tarif-korporat
%attr(0755,simgos,simgos) /var/www/html/production/plugins/tarif-korporat/patch.sh
/var/www/html/production/plugins/tarif-korporat

%post
rm -f /var/www/html/production/webapps/webservice/data/cache/*.php 2>/dev/null || true
if [ -x /var/www/html/production/plugins/tarif-korporat/patch.sh ]; then
    /var/www/html/production/plugins/tarif-korporat/patch.sh || true
fi

%postun
rm -f /var/www/html/production/webapps/webservice/data/cache/*.php 2>/dev/null || true
if [ "$1" -eq 0 ]; then
    mysql -h 127.0.0.1 -u simgos -p'S!MGos2@kemkes.go.id' -e \
        "UPDATE aplikasi.modules SET STATUS = 0 WHERE ID IN ('905001','90500101','90500102','90500103','90500104','90500105','90500106');" \
        2>/dev/null || true
fi
