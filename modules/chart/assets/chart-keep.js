/**
 * Chart: runs just before our copy of Chart.js and saves what `window.Chart` held, often another
 * plugin's copy in another version (big packs ship Chart.js 2, 3 and 4). chart.js keeps ours and
 * puts that back, so each plugin's charts are drawn by the version they were written for.
 */
window.cladChartKeep = { had: 'Chart' in window, lib: window.Chart };
