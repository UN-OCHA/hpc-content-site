(function ($, Drupal, once) {

  const previews = new WeakMap();

  function stopPreview(iframe) {
    const preview = previews.get(iframe);
    if (preview) {
      clearInterval(preview.updater);
      iframe.removeEventListener('load', preview.resize);
      document.title = preview.originalTitle;
      previews.delete(iframe);
    }
  }

  Drupal.NcmsNodePreview = {};

  Drupal.NcmsNodePreview.resize = function ($iframe) {
    const iframe = $iframe.get(0);
    if (!iframe || !iframe.isConnected) {
      return;
    }

    // The document root may be unavailable while the iframe is navigating.
    const root = iframe.contentDocument?.documentElement;
    if (root) {
      iframe.style.height = `${root.scrollHeight}px`;
    }
  };

  /**
   * Attaches the behavior.
   */
  Drupal.behaviors.NcmsNodePreview = {
    attach: function (context) {
      once('ncms-node-preview', 'iframe#node-preview', context).forEach(function (iframe) {
        const resize = function () {
          if (!iframe.isConnected) {
            stopPreview(iframe);
            return;
          }
          Drupal.NcmsNodePreview.resize($(iframe));
        };
        previews.set(iframe, {
          originalTitle: document.title,
          resize: resize,
          // Keep tracking height changes after the initial iframe load.
          updater: setInterval(resize, 1000),
        });
        iframe.addEventListener('load', resize);
        // Also handle an iframe that finished loading before behavior attachment.
        resize();

        // Set the page title, this might also be used to create file names
        // when printing to PDF using default browser features.
        document.title = iframe.dataset.pageTitle;
      });
    },

    detach: function (context, settings, trigger) {
      if (trigger === 'unload') {
        once.remove('ncms-node-preview', 'iframe#node-preview', context).forEach(stopPreview);
      }
    }
  };
})(jQuery, Drupal, once);

// Create a scroll function that can be called from the preview iframe.
function ncmsPreviewScrollToPoint(top) {
  jQuery('#drupal-modal').animate({ scrollTop: top }, 'fast');
}
