<?php

require_once __DIR__ . "/../config.php";
require_once __DIR__ . "/../helpers/response.php";

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {

    case 'GET':
        // get disini
        // GET ny ID 
        // url: mahasiswa.php?id=[id]
        if (isset($_GET['id'])) {
             $id = (int) ($_GET['id'] ?? 0);

            $stmt = mysqli_prepare($koneksi, "SELECT m.id, m.nama, m.nim, j.nama_jurusan as jurusan FROM mahasiswa m LEFT JOIN jurusan j ON m.jurusan_id = j.id WHERE m.id = ?");

            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            $r = mysqli_stmt_get_result($stmt);


            // ini jika query eror
            if (!$r) {
                sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
            }

            $data = mysqli_fetch_assoc($r);

            if (!$data) { // jika data mahasiswa tidak ada
                sendResponse(
                    false,
                    "mahasiswa tidak ditemukan",
                    null,
                    404
                );
            }

            sendResponse(true, "berhasil", $data, 200);
        }

        //search
        // api/mahasiswa.php?search=<text atau nim yang dicari>
        if (isset($_GET['search'])) {
          $search = $_GET['search'] ?? "";
            $term = "%$search%";

            $stmt = mysqli_prepare($koneksi, "SELECT m.id, m.nama, m.nim, j.nama_jurusan AS jurusan FROM mahasiswa m LEFT JOIN jurusan j on m.jurusan_id = j.id WHERE m.nama LIKE ? OR m.nim LIKE ? ORDER BY m.id DESC");   
            mysqli_stmt_bind_param($stmt, "ss", $term, $term);
            mysqli_stmt_execute($stmt);
            $r = mysqli_stmt_get_result($stmt);

            //ini kalau query gagal
            if (!$r) {
                sendResponse(
                    false,
                    "query gagal: " . mysqli_error($koneksi),
                    null,
                    500
                );
            }
            // tampung data, karena data lebih dari 1
            $data = [];
            // masukan data ke dalam $data
            while ($row = mysqli_fetch_assoc($r)) {
                $data[] = $row;
            }
            // kirim response
            sendResponse(true, "berhasil", $data, 200);
        }

        //pagination
        //url: api/mahasiswa.php?page=int
        //url: api/mahasiswa.php?limit=int
        //url: api/mahasiswa.php?page=int&limit=int
        if (isset($_GET['page']) || isset($_GET['limit'])) {
            // ini kondeisi cek apakah data get page ada? kalau ada jadikan get page interger, 
            $page = isset($_GET['page'])
                ? (int)$_GET['page']
                : 1;

            $limit = isset($_GET['limit'])
                ? (int)$_GET['limit']
                : 10;

            if ($page < 1) {
                $page = 1;
            }

            if ($limit < 1) {
                $limit = 10;
            }

            $offset = ($page - 1) * $limit;


             $q = "SELECT m.id, m.nama, m.nim, j.nama_jurusan AS jurusan FROM mahasiswa m LEFT JOIN jurusan j on m.jurusan_id = j.id ORDER BY m.id DESC LIMIT $limit OFFSET $offset";
            $r = mysqli_query($koneksi, $q);
            //ini kalau query gagal
            if (!$r) {sendResponse(false,"query gagal: " . mysqli_error($koneksi),null,500);
            }
            //tampung data, karena data lebih dari 1
            $data = [];
            // masukkan data ke dalam $data
            while ($row = mysqli_fetch_assoc($r)) {
                $data[] = $row;
            }

            sendResponse(true, "berhasil", $data, 200);
        }
        
        
        break;

    case 'POST' :
        
        $input = json_decode(file_get_contents("php://input"), true);

        if (!$input || !isset($input['nama']) || !isset($input['nim']) || !isset($input['jurusan_id'])) {
            sendResponse(false, "field nama, nim, dan jurusan_id wajib", null, 400);
        }

        $nama = $input['nama'];
        $nim = $input['nim'];
        $jurusan_id = (int) $input['jurusan_id'];

        $cek = mysqli_query($koneksi, "SELECT id FROM jurusan WHERE id = '$jurusan_id'");
        if (mysqli_num_rows($cek) == 0) {
            sendResponse(false, "jurusan id tidak ditemukan", null, 404);
        }

        $cekNim = mysqli_query($koneksi, "SELECT id FROM mahasiswa WHERE nim = '$nim'");
        if (mysqli_num_rows($cekNim) > 0) {
            sendResponse(false, "nim sudah terdaftar", null, 409);
        }

        $stmt = mysqli_prepare(
            $koneksi, "INSERT INTO mahasiswa (nama, nim, jurusan_id, created_at) VALUES (?, ?, ?, CURDATE())"
        );
        mysqli_stmt_bind_param($stmt, "ssi", $nama, $nim, $jurusan_id);
        
        if (mysqli_stmt_execute($stmt)) {
            sendResponse(true, "data tersimpan " , ["id" => mysqli_insert_id($koneksi)], 201);
        } else {
            sendResponse(false, mysqli_error($koneksi), null, 500);
        }

        break;

    case 'PUT':
        // put disini
        $input = json_decode(file_get_contents('php://input'), true);
        //cek apakah  nim, nama dan jurusan_id ada didalam body yang dikirim ?
        if (!$input || !isset($input['nama']) || !isset($input['nim'])  || !isset($input['jurusan_id'])) {
            sendResponse(false, "field nama, nim, jurusan_id tidak boleh kosong", null, 400);
        }
        
        $id =$_GET['id'];

        $nama = $input['nama'];
        $nim = $input['nim'];
        $jurusan_id = $input['jurusan_id'];

        // cek apakah mahasiswa dengan id ada?
    
        $cek_mahasiswa = mysqli_query($koneksi, "SELECT id FROM mahasiswa WHERE id = '$id'");
        // jika tidak ada error 404
        if (mysqli_num_rows($cek_mahasiswa) == 0) {
            sendResponse(false, "Mahasiswa tidak ditemukan", null, 404);
        }

        // cek apakah jurusan ada?
        $cek_jurusan = mysqli_query($koneksi, "SELECT * FROM jurusan WHERE id = '$jurusan_id'");
        if (mysqli_num_rows($cek_jurusan) == 0) {
            sendResponse(false, "jurusan tidak ditemukan", null, 404);
        }

        //cek apakah nim sudah ada atau belum di tabel mahasiswa
        $cek_nim = mysqli_query($koneksi, "SELECT id FROM mahasiswa WHERE nim='$nim' AND id != '$id'");
        if (mysqli_num_rows($cek_nim) > 0) {
            sendResponse(false, "nim sudah terdaftar", null, 409);
        }

        // insert data
        $q = "UPDATE mahasiswa SET nama = '$nama', nim = '$nim', jurusan_id = '$jurusan_id' WHERE id = '$id' ";

        if (mysqli_query($koneksi, $q)) {
            sendResponse(true, "data berhasil diperbarui", ["id" => $id], 201);
        } else {
            sendResponse(false, mysqli_error($koneksi), null, 500);
        }

        break;
    case 'DELETE':
        // url: mmahasiswa.php?id=<id mahasiswa yang ingin dihapus>
        // delete disini
        $id = $_GET['id'];
        
        // cek apakah mahasiswa ada?
         $cek_mahasiswa = mysqli_query($koneksi, "SELECT id FROM mahasiswa WHERE id = '$id'");
        // jika tidak ada error 404
        if (mysqli_num_rows($cek_mahasiswa) == 0) {
            sendResponse(false, "Mahasiswa tidak ditemukan", null, 404);
        }

        // query delete
        $q = "DELETE FROM mahasiswa WHERE id = '$id'";

       if (mysqli_query($koneksi, $q)) {
            sendResponse(true, "data berhasil dihapus", ["id" => $id], 201);
        } else {
            sendResponse(false, mysqli_error($koneksi), null, 500);
        }

        break;
    default:
        sendResponse(false, "method not allowed", null, 405);
        break;
}

die;