        </main>
    </div>
</div>
<script>
(function(){
  var s=document.querySelector('.bo-side'),b=document.getElementById('boBurger'),c=document.getElementById('boScrim');
  function t(o){s.classList.toggle('open',o);c.classList.toggle('open',o);}
  if(b)b.addEventListener('click',function(){t(!s.classList.contains('open'));});
  if(c)c.addEventListener('click',function(){t(false);});
})();
</script>
<?php if (!empty($withValidation)): ?><script src="<?= h(asset('js/validation.js')) ?>"></script><?php endif; ?>
</body>
</html>
