<?php
/**
 * Unified Collapsible FAQ Accordion Renderer (All questions start collapsed; click question to toggle answer).
 *
 * @param array<int, array{q?: string, a?: string, question?: string, answer?: string}> $faqs
 * @param bool $allowHtmlAnswers Allow safe inline HTML tags (e.g. <strong>) for static curated FAQs.
 */
if (!function_exists('renderJmhFaqItems')) {
    function renderJmhFaqItems(array $faqs, bool $allowHtmlAnswers = false): string {
        if (empty($faqs)) {
            return '';
        }

        ob_start();
        ?>
        <div class="jmh-faq-group space-y-3" data-faq-accordion>
          <?php foreach (array_values($faqs) as $idx => $faq):
            $qText = (string)($faq['q'] ?? $faq['question'] ?? '');
            $aText = (string)($faq['a'] ?? $faq['answer'] ?? '');
            if ($qText === '' && $aText === '') {
                continue;
            }
            $panelId = 'jmh-faq-ans-' . ($idx + 1) . '-' . substr(md5($qText), 0, 6);
          ?>
            <div class="jmh-faq-item rounded-2xl border-2 border-slate-200/90 hover:border-joule-brightblue/80 bg-slate-50/75 hover:bg-white transition-all duration-200 overflow-hidden shadow-2xs">
              <button
                type="button"
                onclick="toggleJmhFaq(this)"
                aria-expanded="false"
                aria-controls="<?php echo htmlspecialchars($panelId); ?>"
                class="jmh-faq-btn w-full px-4 py-3.5 sm:px-5 sm:py-4 text-left flex items-center justify-between gap-3 sm:gap-4 cursor-pointer select-none focus:outline-none focus-visible:ring-2 focus-visible:ring-joule-brightblue"
              >
                <span class="flex items-start sm:items-center gap-3 min-w-0">
                  <span class="jmh-faq-num w-7 h-7 rounded-xl bg-blue-100 text-joule-blue font-black text-[11px] flex items-center justify-center shrink-0 transition-colors duration-200 mt-0.5 sm:mt-0">
                    Q<?php echo $idx + 1; ?>
                  </span>
                  <span class="jmh-faq-q font-extrabold text-slate-900 text-xs sm:text-sm leading-snug text-left">
                    <?php echo htmlspecialchars($qText); ?>
                  </span>
                </span>
                <span class="jmh-faq-icon w-8 h-8 rounded-xl bg-white border border-slate-200 text-slate-500 flex items-center justify-center text-xs shrink-0 transition-all duration-200 shadow-2xs" aria-hidden="true">
                  <i class="fa-solid fa-chevron-down"></i>
                </span>
              </button>
              <div
                id="<?php echo htmlspecialchars($panelId); ?>"
                class="jmh-faq-ans hidden px-4 pb-4 pt-3 sm:px-5 sm:pb-5 sm:pl-[3.75rem] text-xs sm:text-[13px] text-slate-600 leading-relaxed border-t border-slate-100 bg-white"
              >
                <?php echo $allowHtmlAnswers ? $aText : nl2br(htmlspecialchars($aText)); ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }
}
