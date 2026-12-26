/* Weekly masterclass date: every Sunday, 11 AM IST. Used by the home, thank-you and join pages.
   If a Sunday has NO webinar, add it here, e.g. ['2027-01-10'], and the next Sunday is used. */
(function(){
  'use strict';
  var SKIP_SUNDAYS = [];

  /* WhatsApp group per masterclass Sunday (thank-you + join pages). A link is used from its
     Sunday onwards until a later one is listed, so a new group = one new line here. */
  var WHATSAPP = {
    '2026-12-27': 'https://chat.whatsapp.com/BEivsCieUX33hRLzVav8cW',
    '2027-01-03': 'https://chat.whatsapp.com/CYOGZSKMsUEBJ7nAlXQL0X'
  };

  var IST = 5.5 * 36e5, DAY = 864e5;
  var MONTHS = ['January','February','March','April','May','June','July','August','September','October','November','December'];
  function two(n){ return (n < 10 ? '0' : '') + n; }

  function make(ist){                       // ist = midnight of that Sunday, as if IST were UTC
    var d = new Date(ist), n = d.getUTCDate(), m = MONTHS[d.getUTCMonth()], y = d.getUTCFullYear();
    var ord = (n > 10 && n < 14) ? 'th' : (['th','st','nd','rd'][n % 10] || 'th');
    return {
      iso: y + '-' + two(d.getUTCMonth() + 1) + '-' + two(n),
      compact: '' + y + two(d.getUTCMonth() + 1) + two(n),
      full: 'Sunday, ' + n + ord + ' ' + m + ' ' + y,       // Sunday, 27th December 2026
      short: 'Sun, ' + n + ord + ' ' + m.slice(0, 3),       // Sun, 27th Dec
      ticket: 'Sun, ' + n + ' ' + m.slice(0, 3) + ' ' + y,  // Sun, 27 Dec 2026
      join: 'Sunday, ' + n + ' ' + m.slice(0, 3) + ' ' + y, // Sunday, 27 Dec 2026
      share: 'Sunday, ' + n + ' ' + m.slice(0, 3),          // Sunday, 27 Dec
      at: function(hour){ return ist - IST + hour * 36e5; } // real timestamp of that hour IST
    };
  }

  window.TWM_DATE = {
    /* The coming Sunday. On a Sunday it moves to the next one at rollHour (24h, IST). */
    next: function(rollHour){
      var now = Date.now() + IST, day = Math.floor(now / DAY) * DAY;
      var add = (7 - new Date(day).getUTCDay()) % 7;
      if (add === 0 && now - day >= rollHour * 36e5) add = 7;
      var e = make(day + add * DAY);
      while (SKIP_SUNDAYS.indexOf(e.iso) > -1) { add += 7; e = make(day + add * DAY); }
      return e;
    },
    from: function(iso){ var t = Date.parse(iso + 'T00:00:00Z'); return isNaN(t) ? null : make(t); },
    /* WhatsApp group link for that Sunday's batch. */
    whatsapp: function(e){
      var days = Object.keys(WHATSAPP).sort(), link = WHATSAPP[days[0]];
      days.forEach(function(d){ if (d <= e.iso) link = WHATSAPP[d]; });
      return link;
    },
    /* Fill every <span data-date="full|short|ticket"> on the page. */
    fill: function(e){
      document.querySelectorAll('[data-date]').forEach(function(el){
        var v = e[el.getAttribute('data-date')];
        if (v && el.textContent !== v) el.textContent = v;
      });
    }
  };
})();
