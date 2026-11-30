<!-- Font Awesome -->
<link rel="stylesheet" href="{{\URL::to('/')}}/plugins/fontawesome-free/css/all.min.css">
@unless (View::hasSection('report_lightweight_assets'))
<!-- Tempusdominus Bootstrap 4 -->
<link rel="stylesheet" href="{{\URL::to('/')}}/plugins/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css">
<!-- iCheck -->
<link rel="stylesheet" href="{{\URL::to('/')}}/plugins/icheck-bootstrap/icheck-bootstrap.min.css">
<!-- JQVMap -->
<link rel="stylesheet" href="{{\URL::to('/')}}/plugins/jqvmap/jqvmap.min.css">
@endunless
<!-- Theme style -->
<link rel="stylesheet" href="{{\URL::to('/')}}/dist/css/adminlte.min.css">
<!-- overlayScrollbars -->
<link rel="stylesheet" href="{{\URL::to('/')}}/plugins/overlayScrollbars/css/OverlayScrollbars.min.css">
@unless (View::hasSection('report_lightweight_assets'))
<!-- Daterange picker -->
<link rel="stylesheet" href="{{\URL::to('/')}}/plugins/daterangepicker/daterangepicker.css">
<!-- summernote -->
<link rel="stylesheet" href="{{\URL::to('/')}}/plugins/summernote/summernote-bs4.min.css">
@endunless

@stack('css')
