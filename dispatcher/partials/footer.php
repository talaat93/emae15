</div><!-- /.d-main -->
</div><!-- /.d-shell -->
<script>
// Mobile sidebar toggle
var toggle = document.getElementById('d-menu-toggle');
var sidebar = document.getElementById('d-sidebar');
if(toggle && sidebar){
  toggle.addEventListener('click',function(){sidebar.classList.toggle('open');});
  document.addEventListener('click',function(e){if(sidebar.classList.contains('open')&&!sidebar.contains(e.target)&&!toggle.contains(e.target))sidebar.classList.remove('open');});
}
</script>
<script src="<?= e(asset_url('assets/js/filtre.js')) ?>"></script>
<script src="<?= e(asset_url('assets/js/cp.js')) ?>"></script>
<script src="<?= e(asset_url('assets/js/email.js')) ?>"></script>
<script src="<?= e(asset_url('assets/js/saisie.js')) ?>"></script>
<script src="<?= e(asset_url('assets/js/recherche.js')) ?>"></script>
<script src="<?= e(asset_url('assets/js/journal.js')) ?>"></script>
<script src="<?= e(asset_url('assets/js/messagerie.js')) ?>"></script>
</body></html>
