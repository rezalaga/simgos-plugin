-- Mengaktifkan hook loader AiCoding.js di SIMGOS2 (properti_config ID 700001).
-- Tanpa enabled=true, menu Master > AI Klaim menampilkan pesan:
-- "Komponen AI Klaim (SimgosAi.Settings) sedang dalam pengembangan atau belum terpasang."
UPDATE aplikasi.properti_config
   SET VALUE = '{"enabled": true, "package": "AiCoding"}'
 WHERE ID = 700001;
