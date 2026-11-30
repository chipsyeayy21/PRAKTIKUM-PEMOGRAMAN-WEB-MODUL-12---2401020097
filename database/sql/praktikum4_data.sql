USE praktikum_web_2401020097;

INSERT INTO program_studi (nama_prodi) VALUES
    ('Teknik Perkapalan'),
    ('Teknik Elektro');

INSERT INTO mahasiswa
    (nim, nama, email, usia, program_studi_id)
VALUES
    ('2401030011', 'Raka Wijaya', 'raka.wijaya@example.com', 19, 1),
    ('2401030012', 'Dewi Anggraini', 'dewi.anggraini@example.com', 20, 1),
    ('2401040021', 'Fajar Nugraha', 'fajar.nugraha@example.com', 21, 2),
    ('2401040099', 'Data Sementara', 'sementara@example.com', 18, 2);

UPDATE mahasiswa
SET email = 'raka.w@example.com'
WHERE nim = '2401030011';

DELETE FROM mahasiswa
WHERE nim = '2401040099';

SELECT m.nim, m.nama, m.email, m.usia, p.nama_prodi
FROM mahasiswa AS m
JOIN program_studi AS p
    ON p.id = m.program_studi_id
ORDER BY m.nim;