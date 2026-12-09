      </div><!-- Close MAIN PAGE WRAPPER -->

      <!-- DASHBOARD BOTTOM FOOTER -->
      <footer class="mt-auto bg-white border-t border-slate-200 py-4 px-4 sm:px-6 text-center lg:text-left text-xs text-slate-500 flex flex-col lg:flex-row items-center justify-between gap-2.5">
        <div class="flex flex-col sm:flex-row flex-wrap items-center justify-center gap-1 sm:gap-2">
          <span>&copy; <?php echo date('Y'); ?> Joule Machine Hub. All rights reserved.</span>
          <span class="hidden sm:inline text-slate-300" aria-hidden="true">&bull;</span>
          <span class="inline-flex flex-wrap items-center justify-center gap-1">
            <span>SEO, Website Design &amp; Development by</span>
            <a href="https://digizentrix.com/" target="_blank" rel="noopener noreferrer" class="font-bold text-slate-700 hover:text-blue-600 transition-colors inline-flex items-center gap-1">
              <span>Digizentrix</span>
              <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i>
            </a>
          </span>
        </div>
        <div class="flex flex-wrap items-center justify-center gap-3 sm:gap-4 text-xs text-slate-500">
          <a href="/#faqs" class="hover:text-blue-600 transition-colors">Seller Help</a>
          <a href="/#faqs" class="hover:text-blue-600 transition-colors">Terms of Service</a>
          <a href="membership.php" class="text-blue-600 font-bold hover:underline">Membership</a>
        </div>
      </footer>

    </main>
  </div><!-- Close flex-1 flex min-w-0 -->

  <script>
    function toggleDashboardSidebar() {
      const sidebar = document.getElementById('dashboardSidebar');
      const backdrop = document.getElementById('dashboardBackdrop');
      if (!sidebar) return;
      
      if (sidebar.classList.contains('-translate-x-full')) {
        sidebar.classList.remove('-translate-x-full');
        if (backdrop) backdrop.classList.remove('hidden');
      } else {
        sidebar.classList.add('-translate-x-full');
        if (backdrop) backdrop.classList.add('hidden');
      }
    }
  </script>
</body>
</html>
