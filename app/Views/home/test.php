<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/css/bootstrap.min.css"
        integrity="sha384-zCbKRCUGaJD651Z7T8t4s5q4Kh35hmP8g6IVj2X9j3A3H6MenT/n4w1R/OSkCX6B" crossorigin="anonymous">

    <style>
        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #ccc;
            padding: 10px;
        }

        th {
            background-color: #f2f2f2;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }
    </style>
</head>

<body>

    <h1>Dashboard</h1>

    <hr>

    <h2>Barang dibawah Jumlah minimum Persediaan (buffer stock)</h2>

    <table class="table table-bordered">
        <thead>
            <tr>
                <th>No</th>
                <th>Kode</th>
                <th>Nama</th>
                <th>Merk</th>
                <th>Harga</th>
                <th>Buffer Stock</th>
                <th>Stock</th>
                <th>Satuan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td>0000001</td>
                <td>Spidol Boardmaker (Hitam)</td>
                <td>Snowman</td>
                <td>Rp. 5.500,-</td>
                <td>10</td>
                <td>10</td>
                <td>Box (12 pcs)</td>
            </tr>
            <tr>
                <td>2</td>
                <td>0000002</td>
                <td>Spidol Boardmaker (Hijau)</td>
                <td>Snowman</td>
                <td>Rp. 5.500,-</td>
                <td>5</td>
                <td>3</td>
                <td>Box (12 pcs)</td>
            </tr>
            <tr>
                <td>3</td>
                <td>0000003</td>
                <td>Doubletape</td>
                <td>Naici</td>
                <td>Rp. 8.000,-</td>
                <td>201</td>
                <td>15</td>
                <td>pcs</td>
            </tr>
            <tr>
                <td>4</td>
                <td>0000004</td>
                <td>Doubletape Foam</td>
                <td>Naici</td>
                <td>Rp. 12.000,-</td>
                <td>20</td>
                <td>18</td>
                <td>pcs</td>
            </tr>
            <tr>
                <td>5</td>
                <td>0000005</td>
                <td>Mouse Wireless</td>
                <td>Logitech M171</td>
                <td>Rp. 215.000,-</td>
                <td>15</td>
                <td>15</td>
                <td>pcs</td>
            </tr>
            <tr>
                <td>6</td>
                <td>0000006</td>
                <td>Gula Pasir</td>
                <td>Gulaku</td>
                <td>Rp. 12.000,-</td>
                <td>15</td>
                <td>14</td>
                <td>kg</td>
            </tr>
            <tr>
                <td>7</td>
                <td>0000007</td>
                <td>Kopi Bubuk Kapal Api Kopi Lampung 250 gram</td>
                <td>Kapal Api</td>
                <td>Rp. 9.000,-</td>
                <td>60</td>
                <td>55</td>
                <td>pcs</td>
            </tr>
        </tbody>
    </table>

    <hr>

    <h2>Permintaan Barang</h2>

    <table class="table table-bordered">
        <thead>
            <tr>
                <th>No</th>
                <th>Kode</th>
                <th>Nama</th>
                <th>Merk</th>
                <th>Harga</th>
                <th>Jumlah</th>
                <th>Satuan</th>
            </tr>