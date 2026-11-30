<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PerbaikiDataSekolahSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */

    // php artisan db:seed --class=PerbaikiDataSekolahSeeder
    public function run(): void
    {
        $datas = $this->dataBeritaAcara();


        foreach ($datas as $key => $data) {
            // print_r($data);exit;

            $c = Customer::where('nama_customer',$data->satuan_pendidikan)->get();

            if($c->count() < 1){
                print_r($data);exit;
            }else{
                Customer::where('nama_customer',$data->satuan_pendidikan)->update([
                    'nama_kepala_sekolah'=>$data->nama,


                    'no_wa'=>$data->no_handphone,
                    'no_wa_kepala_sekolah'=>$data->no_handphone,
                    'alamat'=>$data->alamat,


                    // 'nama_kepala_sekolah'=>$data->satuan_pendidikan
                ]);
                print_r(["qty"=> $c->count(),"nama_sekolah"=>$data->satuan_pendidikan]);
            }

        }
    }



    function dataBeritaAcara()  {
        return json_decode('[{"nama":"Susi Anggereini; S.Pd","nip":"000","jabatan":"Kepala Sekolah","satuan_pendidikan":"Sekolah Khusus Istiqomah Samarinda","alamat":"Jalan Sukses Blok A Nomor 6 Kelurahan Sambutan Kota Samarinda Provinsi Kalimanta","no_handphone":"085250843164","filename":"BASP_Sekolah Khusus Istiqomah Samarinda.pdf","status":"success"},{"nama":"Farah Flamboyant","nip":"","jabatan":"Kepala Sekolah","satuan_pendidikan":"Sekolah Khusus Pelita Bunda","alamat":"Jl. Markisa No. 58","no_handphone":"081347279797","filename":"BASP_Sekolah Khusus Pelita Bunda.pdf","status":"success"},{"nama":"Damayanti Nahampun; S.Pd","nip":"000","jabatan":"Kepala Sekolah","satuan_pendidikan":"Sekolah Khusus Santo Fransiskus Assisi","alamat":"Jalan: Mayor (Pol) Zaenal Arifin No. 40 Rt. 18 Damai Baru Balikpapan Selatan Kal","no_handphone":"081376295415","filename":"BASP_Sekolah Khusus Santo Fransiskus Assisi.pdf","status":"success"},{"nama":"Maria Magdalena Pohan","nip":"000","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB BAHASA HATI","alamat":"JL. SOEKARNO HATTA KM. 2+900, Desa Singa Gembara, Kecamatan Sangatta Utara; Kab. Kutai Timur Kalimantan Timur","no_handphone":"082151691090","filename":"BASP_SLB BAHASA HATI.pdf","status":"success"},{"nama":"Subur, S.Pd","nip":"","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB Bhakti Pertiwi Kaltim","alamat":"jl. proklamasi 4 no. 24 Rt. 53, Kel. Sungai Pinang Dalam,Kec. Sungai Pinang, Kota Samarinda","no_handphone":"082159817079","filename":"BASP_SLB Bhakti Pertiwi Kaltim.pdf","status":"success"},{"nama":"Risna Renden,S.Pd","nip":"000","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB Bina Kasih Mandiri","alamat":"Jl. Soekarno Hatta","no_handphone":"085256110170","filename":"BASP_SLB Bina Kasih Mandiri.pdf","status":"success"},{"nama":"SURIANI","nip":"000","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB BORNEO CENTER","alamat":"JL. Mulawarman NO 23 Tj Limau","no_handphone":"081347570971","filename":"BASP_SLB BORNEO CENTER.pdf","status":"success"},{"nama":"Muhammad Usliansyah, S. Pd","nip":"6472030409790008","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB C D UNTUNG TUAH","alamat":"J1. Samratulangi Rt 05 Kel. Gunung Panjang","no_handphone":"081253734511","filename":"BASP_SLB C D UNTUNG TUAH.pdf","status":"success"},{"nama":"Yuni Anawati","nip":"0000","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB CEMARA WILIS","alamat":"JL. Bukit Salam no 32 RT 09 Sempaja Timur","no_handphone":"081346549326","filename":"BASP_SLB CEMARA WILIS.pdf","status":"success"},{"nama":"Priyanti, S.Pd","nip":"000","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB DAARUSSALAAM","alamat":"Gg. Dayung RT. 04 / G. II","no_handphone":"081231087250","filename":"BASP_SLB DAARUSSALAAM.pdf","status":"success"},{"nama":"TUTIK SUWARNI, S.Pd.","nip":"000","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB DHARMA KENCANA BALIKPAPAN","alamat":"Jl. Pembangunan No.30 Blok A","no_handphone":"082150248699","filename":"BASP_SLB DHARMA KENCANA BALIKPAPAN.pdf","status":"success"},{"nama":"Masronalliansyah,S .Pd","nip":"000","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB Harapan Insani","alamat":"Jl. Mulawarman","no_handphone":"085183354979","filename":"BASP_SLB Harapan Insani.pdf","status":"success"},{"nama":"Hj. Harni, S. Pd.","nip":"","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB KUTAI KARTANEGARA TENGGARONG","alamat":"JI. Mawar, No. 5, Rt. 13, Kel. Sukarame","no_handphone":"082157376990","filename":"BASP_SLB KUTAI KARTANEGARA TENGGARONG.pdf","status":"success"},{"nama":"Dwi Ikasanti, SPd","nip":"000","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB MUTIARA KASIH","alamat":"J1. A.wahab Syahrani 1","no_handphone":"081347454879","filename":"BASP_SLB MUTIARA KASIH.pdf","status":"success"},{"nama":"Alek Sandra Ekawati, S.Sos","nip":"000","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB MUTMAINNAH","alamat":"JIn. Gerbang Dayaku; GG. Abadi II, RT.017, Loa Ranten, KEL. Loa Janan Ulu; KEC. Loa Janan; KAB. Kutai Kartanegara","no_handphone":"081216652273","filename":"BASP_SLB MUTMAINNAH.pdf","status":"success"},{"nama":"Imas Nurfathonah","nip":"","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB NEGERI BONTANG","alamat":"Jl Kapten Piere Tandean","no_handphone":"081347097996","filename":"BASP_SLB NEGERI BONTANG.pdf","status":"success"},{"nama":"Haristo; S.Pd.","nip":"19691012","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB NEGERI KUTAI TIMUR","alamat":"JL. Guru Besar, Sengatta Utara","no_handphone":"081251161097","filename":"BASP_SLB NEGERI KUTAI TIMUR.pdf","status":"success"},{"nama":"Damianus Dalung L","nip":"","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB Negeri Long Bagun","alamat":"J1. Bang Kueng RT. VI Kampung Long Melaham Kecamatan Long Bagun","no_handphone":"081253222867","filename":"BASP_SLB Negeri Long Bagun.pdf","status":"success"},{"nama":"Khofni, S.Pd","nip":"1967041319920410001","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB NEGERI PENAJAM PASER UTARA","alamat":"Gunung Steleng","no_handphone":"081350766375","filename":"BASP_SLB NEGERI PENAJAM PASER UTARA.pdf","status":"success"},{"nama":"Margono, S. Pd","nip":"196608261995011001","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB NEGERI SAMARINDA","alamat":"JALAN PELITA NO. 16","no_handphone":"085752525530","filename":"BASP_SLB NEGERI SAMARINDA.pdf","status":"success"},{"nama":"Dr. Masluhi, S.","nip":"196907311991031005","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB NEGERI TANJUNG REDEB","alamat":"Jln. Durian II Tanjung Redeb","no_handphone":"08125406611","filename":"BASP_SLB NEGERI TANJUNG REDEB.pdf","status":"success"},{"nama":"Erni Sulistyaningsih; S.Pd. MPd","nip":"196909192003122005","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB NEGERI TENGGARONG","alamat":"Jln. Kemuning No.41","no_handphone":"081350037177","filename":"BASP_SLB NEGERI TENGGARONG.pdf","status":"success"},{"nama":"Zulhijjah, S.Pd","nip":"6474016805840006","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB PERMATA BUNDA","alamat":"Jl. Ahmad Yani","no_handphone":"0811599584","filename":"BASP_SLB PERMATA BUNDA.pdf","status":"success"},{"nama":"Yuliatin Chasanah","nip":"","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB TUNAS BANGSA","alamat":"Jl. Kutilang Rss Damai Iii Rt. 28","no_handphone":"082153214262","filename":"BASP_SLB TUNAS BANGSA.pdf","status":"success"},{"nama":"Baderi","nip":"","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB TUNAS HARAPAN","alamat":"J1. Swadayalgg. Soponyono IV Kel. Handil Bakti Kec. Palaran","no_handphone":"085250402074","filename":"BASP_SLB TUNAS HARAPAN.pdf","status":"success"},{"nama":"Kusrachmawati, S.Pd","nip":"000","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB Tunas Mandiri","alamat":"Jl. Moch. Hatta Gg. Al-Ikhlas RT. 18","no_handphone":"081241402215","filename":"BASP_SLB Tunas Mandiri.pdf","status":"success"},{"nama":"Lisda wati","nip":"","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB UNTUNG TUAH","alamat":"Jln. Pelita No.15 Samarinda","no_handphone":"082255134675","filename":"BASP_SLB UNTUNG TUAH.pdf","status":"success"},{"nama":"Mohd Armaniansyah; S.Pd","nip":"000","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB WIDYA KARYA","alamat":"JL. REVOLUSI GANG TERATAI (TERATAI IV) NO. 06 RT. 38, Kelurahan Lok Bahu, Kecamatan Sungai Kunjang Samarinda; Kalimantan Timur; 0838-7827-9188","no_handphone":"081346227812","filename":"BASP_SLB WIDYA KARYA.pdf","status":"success"},{"nama":"Miraningsih; S.Pd","nip":"000","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB YAYASAN PENDIDIKAN AMALI BONTANG","alamat":"JL. KAPAL FERI NO. 24 RT 009","no_handphone":"08115969969","filename":"BASP_SLB YAYASAN PENDIDIKAN AMALI BONTANG.pdf","status":"success"},{"nama":"Mutohar","nip":"","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLB YPK","alamat":"Equator Hotel Pkt","no_handphone":"081347777378","filename":"BASP_SLB YPK.pdf","status":"success"},{"nama":"Solikatun Napiah","nip":"197808162005012009","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLBN BALIKPAPAN","alamat":"Jalan Letkol Pol HM.Asnawi Arbain RT 14 Kelurahan Sepinggan Raya","no_handphone":"082155458249","filename":"BASP_SLBN BALIKPAPAN.pdf","status":"success"},{"nama":"Paina Mardyati","nip":"","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLBN Kutai Barat","alamat":"Barong Tongkok","no_handphone":"082350264268","filename":"BASP_SLBN Kutai Barat.pdf","status":"success"},{"nama":"Lilik Farida","nip":"","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLBN PEMBINA PROV KALTIM","alamat":"J1. Padat Karya; Sempaja","no_handphone":"08125332760","filename":"BASP_SLBN PEMBINA PROV KALTIM.pdf","status":"success"},{"nama":"Sukamto","nip":"196808181994121005","jabatan":"Kepala Sekolah","satuan_pendidikan":"SLBN TANAH GROGOT","alamat":"JLDI Panjaitan Desa Tapis Kecamatan Tanah Grogot Kab. Paser","no_handphone":"081382109756","filename":"BASP_SLBN TANAH GROGOT.pdf","status":"success"}]');
    }
}
