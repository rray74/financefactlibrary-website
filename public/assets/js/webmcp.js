/*
 * WebMCP: lets an AI agent running in the visitor's browser search the site as a tool, instead of driving the page.
 * One tool, search_finance_facts, which calls the site's own search (/search/?q=...&format=json) and returns the
 * matching pages with their addresses. Read-only, no personal data. Does nothing where the browser has no
 * navigator.modelContext. The header search form also carries declarative toolname attributes (includes/header.php).
 */
(function () {
  var registered = false;

  function register() {
    if (registered) {
      return true;
    }
    if (!('modelContext' in navigator) || typeof navigator.modelContext.registerTool !== 'function') {
      return false;
    }
    registered = true;
    try {
      navigator.modelContext.registerTool({
        name: 'search_finance_facts',
        description: 'Search Finance Fact Library for a personal finance figure, rate, threshold, guide or glossary term, such as "state pension age" or "ISA allowance". Returns matching fact pages, guides and terms, each with its type, address, country, topic and a short description. Every figure on the site shows its official source and the date it was checked.',
        inputSchema: {
          type: 'object',
          properties: {
            query: { type: 'string', description: 'What to look for, in plain words.', maxLength: 80 },
            country: { type: 'string', description: 'Optional two-letter country prefix to search only one country: uk, au, nz, ca, us, ie, za or sg. Leave out to search every country.' }
          },
          required: ['query']
        },
        annotations: { readOnlyHint: true },
        execute: async function (input) {
          var query = String((input && input.query) || '').trim().slice(0, 80);
          var country = String((input && input.country) || '').toLowerCase();
          var path = /^[a-z]{2}$/.test(country) ? '/' + country + '/search/' : '/search/';
          var response = await fetch(path + '?format=json&q=' + encodeURIComponent(query), { headers: { Accept: 'application/json' } });
          if (!response.ok) {
            return { content: [{ type: 'text', text: 'Search failed (HTTP ' + response.status + ').' }], isError: true };
          }
          return { content: [{ type: 'text', text: await response.text() }] };
        }
      });
    } catch (e) {
      // A browser with a different WebMCP shape, or a tool already registered: nothing to do.
    }
    return true;
  }

  // Try now. An agent's browser may add navigator.modelContext a moment after the page starts, so if it isn't there
  // yet, try again when the page has finished loading and then every quarter of a second for five seconds.
  if (register()) {
    return;
  }
  window.addEventListener('load', register);
  var tries = 0;
  var timer = setInterval(function () {
    if (register() || ++tries >= 20) {
      clearInterval(timer);
    }
  }, 250);
})();
