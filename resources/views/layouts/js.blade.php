<!-- jQuery -->
<script src="{{\URL::to('/')}}/plugins/jquery/jquery.min.js"></script>
@unless (View::hasSection('report_lightweight_assets'))
<!-- jQuery UI 1.11.4 -->
<script src="{{\URL::to('/')}}/plugins/jquery-ui/jquery-ui.min.js"></script>
<!-- Resolve conflict in jQuery UI tooltip with Bootstrap tooltip -->
<script>
    $.widget.bridge('uibutton', $.ui.button)
</script>
@endunless
<!-- Bootstrap 4 -->
<script src="{{\URL::to('/')}}/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script>
    // Menu dropdown (tombol Aksi) di dalam .table-responsive memakai posisi fixed, supaya tidak
    // terpotong walau tabel tetap bisa digeser di HP. Jangan mematikan geser tabel dengan
    // overflow: visible; tabel lebar jadi meluber keluar layar.
    (function () {
        function aturDropdownTabel(e) {
            var tombol = e.target.closest ? e.target.closest('.table-responsive [data-toggle="dropdown"]') : null;
            // Bootstrap membaca opsi ini saat dropdown pertama kali dibuat, jadi cukup dipasang sekali.
            if (tombol && !$.data(tombol, 'bs.dropdown')) {
                $(tombol).data({ boundary: 'window', popperConfig: { positionFixed: true } });
            }
        }
        // Fase capture berjalan sebelum handler Bootstrap membuat dropdown-nya.
        document.addEventListener('click', aturDropdownTabel, true);
        document.addEventListener('keydown', aturDropdownTabel, true);
    })();
</script>
@unless (View::hasSection('report_lightweight_assets'))
<!-- ChartJS -->
<script src="{{\URL::to('/')}}/plugins/chart.js/Chart.min.js"></script>
<!-- Sparkline -->
<script src="{{\URL::to('/')}}/plugins/sparklines/sparkline.js"></script>
<!-- JQVMap -->
<script src="{{\URL::to('/')}}/plugins/jqvmap/jquery.vmap.min.js"></script>
<script src="{{\URL::to('/')}}/plugins/jqvmap/maps/jquery.vmap.usa.js"></script>
<!-- jQuery Knob Chart -->
<script src="{{\URL::to('/')}}/plugins/jquery-knob/jquery.knob.min.js"></script>
<!-- daterangepicker -->
<script src="{{\URL::to('/')}}/plugins/moment/moment.min.js"></script>
<script src="{{\URL::to('/')}}/plugins/daterangepicker/daterangepicker.js"></script>
<!-- Tempusdominus Bootstrap 4 -->
<script src="{{\URL::to('/')}}/plugins/tempusdominus-bootstrap-4/js/tempusdominus-bootstrap-4.min.js"></script>
<!-- Summernote -->
<script src="{{\URL::to('/')}}/plugins/summernote/summernote-bs4.min.js"></script>
@endunless
<!-- overlayScrollbars -->
<script src="{{\URL::to('/')}}/plugins/overlayScrollbars/js/jquery.overlayScrollbars.min.js"></script>
<!-- AdminLTE App -->
<script src="{{\URL::to('/')}}/dist/js/adminlte.js"></script>



@stack('js')
