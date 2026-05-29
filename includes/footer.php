
</div><!-- content -->
</div><!-- page-wrapper -->
</div><!-- main-wrapper -->

<script src="assets/js/jquery-3.6.0.min.js"></script>
<script src="assets/js/feather.min.js"></script>
<script src="assets/js/jquery.slimscroll.min.js"></script>
<script src="assets/js/jquery.dataTables.min.js"></script>
<script src="assets/js/dataTables.bootstrap4.min.js"></script>
<script src="assets/js/bootstrap.bundle.min.js"></script>
<script src="assets/plugins/apexchart/apexcharts.min.js"></script>
<script src="assets/plugins/toastr/toastr.min.js"></script>
<script src="assets/js/script.js"></script>
<script>
$(document).ready(function() {
    if ($('.datatable').length) {
        $('.datatable').each(function () {
            if (!$.fn.DataTable.isDataTable(this)) {
                $(this).DataTable({
                    language: {
                        url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/id.json'
                    }
                });
            }
        });
    }

    // Toastr options
    toastr.options = {
        "progressBar": true,
        "positionClass": "toast-top-right",
        "timeOut": "3000"
    };

    <?php if (isset($_SESSION['msg'])): ?>
        toastr.success("<?= $_SESSION['msg'] ?>");
        <?php unset($_SESSION['msg']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['err'])): ?>
        toastr.error("<?= $_SESSION['err'] ?>");
        <?php unset($_SESSION['err']); ?>
    <?php endif; ?>
});
</script>
</body>
</html>
