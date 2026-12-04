Name:           simgos-plugin-monitoring-order-eresep
Version:        1.0.0
Release:        1%{?dist}
Summary:        Plugin Monitoring Order E-Resep untuk SIMGoS2 (Menu Monitoring + Hak Akses 900001)
License:        Proprietary
BuildArch:      noarch

%description
Plugin independen untuk memantau order e-resep yang belum diterima, belum final,
dan belum diserahkan (telaah akhir) di menu Monitoring SIMGoS2, dilengkapi aksi
Finalisasi dan Pembatalan (terpilih maupun keseluruhan) serta pengaturan hak akses
GPAM pada ID modul 900001-90000103 tanpa memodifikasi file core SIMGoS2.

%install
rm -rf %{buildroot}
mkdir -p %{buildroot}/var/www/html/production/webapps/application/SIMpel/packages/classic
mkdir -p %{buildroot}/var/www/html/production/webapps/webservice/config/plugins
mkdir -p %{buildroot}/var/www/html/production/webapps/webservice/plugins/monitoring-order-eresep
mkdir -p %{buildroot}/var/www/html/production/plugins/monitoring-order-eresep

cp -a %{_sourcedir}/src/application/SIMpel/packages/classic/monitoring-order-eresep.js \
      %{buildroot}/var/www/html/production/webapps/application/SIMpel/packages/classic/
cp -a %{_sourcedir}/src/webservice/config/plugins/monitoring-order-eresep.config.php \
      %{buildroot}/var/www/html/production/webapps/webservice/config/plugins/
cp -a %{_sourcedir}/src/webservice/plugins/monitoring-order-eresep/* \
      %{buildroot}/var/www/html/production/webapps/webservice/plugins/monitoring-order-eresep/
cp -a %{_sourcedir}/src/plugins/monitoring-order-eresep/* \
      %{buildroot}/var/www/html/production/plugins/monitoring-order-eresep/

%files
%defattr(-,simgos,simgos,-)
/var/www/html/production/webapps/application/SIMpel/packages/classic/monitoring-order-eresep.js
/var/www/html/production/webapps/webservice/config/plugins/monitoring-order-eresep.config.php
/var/www/html/production/webapps/webservice/plugins/monitoring-order-eresep
%attr(0755,simgos,simgos) /var/www/html/production/plugins/monitoring-order-eresep/patch.sh
/var/www/html/production/plugins/monitoring-order-eresep

%post
# Bersihkan cache config & module map Laminas agar plugin langsung terbaca
rm -f /var/www/html/production/webapps/webservice/data/cache/*.php 2>/dev/null || true

# Jalankan migrasi SQL idempotent untuk modul 900001 & hak akses GPAM
if [ -x /var/www/html/production/plugins/monitoring-order-eresep/patch.sh ]; then
    /var/www/html/production/plugins/monitoring-order-eresep/patch.sh || true
fi

%postun
rm -f /var/www/html/production/webapps/webservice/data/cache/*.php 2>/dev/null || true
if [ "$1" -eq 0 ]; then
    mysql -h 127.0.0.1 -u simgos -p'S!MGos2@kemkes.go.id' -e \
        "UPDATE aplikasi.modules SET STATUS = 0 WHERE ID IN ('900001','90000101','90000102','90000103');" \
        2>/dev/null || true
fi
