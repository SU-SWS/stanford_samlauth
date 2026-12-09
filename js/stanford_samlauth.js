(function (Drupal) {
  'use strict';
  Drupal.behaviors.stanfordSamlauth = {
    attach: function (context) {
      context.querySelectorAll('a.samlauth-login').forEach(function (link) {
        const href = link.getAttribute('href');
        const url = new URL(href.startsWith('/') ? window.location.origin + href : href);

        // Append the destination parameter into the login link to push the user
        // to the desired page after login.
        if (url.searchParams.size === 0 && window.location.search) {
          link.setAttribute('href', href + window.location.search);
        }
      });
    },
  };

})(Drupal);
