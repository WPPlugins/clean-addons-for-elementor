/**
 * Chart: draws each chart with Chart.js when it comes into view, with the font and colours the
 * stylesheet gives it. Everything it shows is also in the data table the server printed. The legend
 * is a list of real buttons, so hiding a series works by keyboard, and the numbers on the chart are
 * a short drawing step of our own.
 *
 * Elementor announces its frontend with a jQuery event, so we listen through jQuery when it's
 * there. Our own code never needs jQuery.
 */
( function () {
	var Library = null;

	// Keeps our copy of the library, so another plugin's copy, loaded later, can't change what we
	// draw with. Whatever was there before ours (chart-keep.js saved it) goes back, so other
	// plugins' charts keep their own version, and a page with no other copy has no global of ours.
	// Until `last`, a page whose library hasn't arrived yet is left as it is.
	function take( last ) {
		var found = window.Chart;
		var keep = window.cladChartKeep;
		var ours = !! found && /^4\./.test( String( found.version ) );
		if ( ! ours && ! last ) {
			return false;
		}
		Library = ours ? found : null;
		if ( keep ) {
			if ( keep.had ) {
				window.Chart = keep.lib;
			} else if ( ours ) {
				try {
					delete window.Chart;
				} catch ( e ) {
					window.Chart = undefined;
				}
			}
			try {
				delete window.cladChartKeep;
			} catch ( e ) {
				window.cladChartKeep = undefined;
			}
		}
		return ours;
	}

	var COLOURS = 8;
	var ROUND = { pie: 1, doughnut: 1 };
	var waiting = [];
	var live = [];
	var observer = null;

	function calm() {
		return window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	}

	function editing() {
		return !! ( window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode() );
	}

	// The same text the server prints in the data table.
	function formatter( number ) {
		return function ( value ) {
			var size = Math.abs( value );
			var text = number.decimals === null ? String( Number( size.toFixed( 10 ) ) ) : size.toFixed( number.decimals );
			var parts = text.split( '.' );
			var whole = number.grouping ? parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, number.group ) : parts[ 0 ];
			return ( value < 0 ? '-' : '' ) + number.prefix + whole + ( parts[ 1 ] ? number.point + parts[ 1 ] : '' ) + number.suffix;
		};
	}

	// Any colour CSS can write, as red, green, blue and alpha: V4 variables can hold more than the library reads.
	var probe = null;
	function pencil() {
		if ( ! probe ) {
			var canvas = document.createElement( 'canvas' );
			canvas.width = 1;
			canvas.height = 1;
			probe = canvas.getContext( '2d', { willReadFrequently: true } );
		}
		return probe;
	}

	function channels( colour ) {
		pencil().clearRect( 0, 0, 1, 1 );
		probe.fillStyle = 'rgba(0,0,0,0)';
		probe.fillStyle = colour;
		probe.fillRect( 0, 0, 1, 1 );
		return probe.getImageData( 0, 0, 1, 1 ).data;
	}

	function rgba( colour, alpha ) {
		var c = channels( colour );
		return 'rgba(' + c[ 0 ] + ',' + c[ 1 ] + ',' + c[ 2 ] + ',' + ( c[ 3 ] / 255 ) * alpha + ')';
	}

	// Black or white, whichever reads better on this colour (WCAG's relative luminance).
	function readableOn( colour ) {
		var c = channels( colour );
		var light = [ 0, 1, 2 ].map( function ( i ) {
			var part = c[ i ] / 255;
			return part <= 0.04045 ? part / 12.92 : Math.pow( ( part + 0.055 ) / 1.055, 2.4 );
		} );
		var luminance = 0.2126 * light[ 0 ] + 0.7152 * light[ 1 ] + 0.0722 * light[ 2 ];
		return ( luminance + 0.05 ) / 0.05 > 1.05 / ( luminance + 0.05 ) ? '#000' : '#fff';
	}

	// A colour over the card, as one flat colour: an outlined bar's pale fill.
	function over( colour, paper, share ) {
		var c = channels( colour );
		var p = channels( paper );
		// On a see-through card, the page shows through instead.
		if ( p[ 3 ] < 255 ) {
			return rgba( colour, share );
		}
		return 'rgba(' + [ 0, 1, 2 ].map( function ( i ) {
			return Math.round( c[ i ] * share + p[ i ] * ( 1 - share ) );
		} ).join( ',' ) + ',1)';
	}

	// The design's shapes, from the stylesheet (spec §3.7): the other designs change these tokens.
	function design( style ) {
		function number( name, fallback ) {
			var value = parseFloat( style.getPropertyValue( '--clad-chart-' + name ) );
			return isNaN( value ) ? fallback : value;
		}
		function colour( name ) {
			return rgba( style.getPropertyValue( '--clad-chart-' + name ).trim() || 'transparent', 1 );
		}
		return {
			corner: number( 'corner', 0 ),
			stroke: number( 'stroke', 0 ),
			gap: number( 'gap', 0 ),
			width: number( 'width', 2 ),
			area: number( 'area', 0.2 ),
			tint: number( 'tint', 1 ),
			hollow: number( 'hollow', 0 ) > 0,
			dash: number( 'dash', 0 ),
			paper: colour( 'paper' ),
			rule: colour( 'rule' ),
			base: colour( 'base' ),
			tip: colour( 'tip' ),
			tipInk: colour( 'tip-ink' ),
			tipLine: colour( 'tip-line' ),
			tipRound: number( 'tip-round', 6 ),
		};
	}

	function palette( style ) {
		var colours = [];
		for ( var i = 1; i <= COLOURS; i++ ) {
			colours.push( style.getPropertyValue( '--clad-chart-c' + i ).trim() || style.getPropertyValue( '--clad-chart-default-' + i ).trim() );
		}
		return colours;
	}

	// Rounds only the far end of a stack, so the segments inside it stay flush. A gap drawn in the
	// card's colour sits inside the bar's edge, so the corner grows by it to look as set.
	function barRadius( radius, stacked, gap ) {
		radius = radius ? radius + gap : 0;
		if ( ! stacked ) {
			return radius;
		}
		return function ( context ) {
			var chart = context.chart;
			var value = context.raw;
			for ( var i = context.datasetIndex + 1; i < chart.data.datasets.length; i++ ) {
				var next = chart.data.datasets[ i ].data[ context.dataIndex ];
				if ( chart.isDatasetVisible( i ) && next !== null && next * value > 0 ) {
					return 0;
				}
			}
			return radius;
		};
	}

	// A design fills a shape with its colour, or (Outline) with a pale flat tint of it under an outline.
	function fill( colour, look ) {
		return look.tint < 1 ? over( colour, look.paper, look.tint ) : rgba( colour, 1 );
	}

	function sides( horizontal, gap ) {
		return horizontal ? { top: gap, bottom: gap, left: 0, right: 0 } : { top: 0, bottom: 0, left: gap, right: gap };
	}

	// Gaps cost each bar a few pixels, so bars too thin to spare them have none.
	function thickEnough( config, box ) {
		if ( config.type !== 'bar' || ! box ) {
			return false;
		}
		var room = config.horizontal ? box.clientHeight : box.clientWidth;
		var share = ( config.barWidth === null ? 80 : config.barWidth ) / 100;
		var each = room / Math.max( 1, config.labels.length ) * share * 0.9 / ( config.stacked ? 1 : Math.max( 1, config.series.length ) );
		return each >= 12;
	}

	function dataset( series, index, config, colours, look ) {
		var type = config.type;
		var colour = colours[ index % COLOURS ];
		var set = { label: series.name, data: series.values };

		if ( ROUND[ type ] ) {
			set.backgroundColor = config.labels.map( function ( label, i ) {
				return fill( colours[ i % COLOURS ], look );
			} );
			set.cladColours = config.labels.map( function ( label, i ) {
				return rgba( colours[ i % COLOURS ], 1 );
			} );
			// Slices part with a line in the card's colour, or are outlined in their own.
			set.borderColor = look.stroke ? set.cladColours : look.paper;
			set.borderWidth = look.stroke || look.gap;
			set.hoverBorderColor = set.borderColor;
			return set;
		}
		set.cladColours = rgba( colour, 1 );
		if ( type === 'bar' ) {
			set.backgroundColor = fill( colour, look );
			if ( config.barWidth !== null ) {
				set.categoryPercentage = config.barWidth / 100;
			}
			// The far end and the sides: outlined in the bar's colour, or parted from the next one by
			// the card's colour. The end on the axis stays open.
			var gap = look.stroke ? 0 : look.gap * ( config.thick ? 1 : 0 );
			set.borderColor = look.stroke ? set.cladColours : look.paper;
			set.hoverBorderColor = set.borderColor;
			set.borderWidth = look.stroke || ( config.stacked ? gap : sides( config.horizontal, gap ) );
			var radius = config.barRadius === null ? look.corner : config.barRadius;
			if ( radius ) {
				set.borderRadius = barRadius( radius, config.stacked, gap );
			}
			return set;
		}
		set.borderColor = set.cladColours;
		set.backgroundColor = rgba( colour, type === 'line' ? 1 : look.area );
		// Points: filled with a ring in the card's colour, or hollow.
		set.pointBackgroundColor = look.hollow ? look.paper : set.cladColours;
		set.pointBorderColor = look.hollow ? set.cladColours : look.paper;
		set.pointBorderWidth = 2;
		set.pointRadius = config.points ? 4 : 0;
		set.pointHoverRadius = 6;
		set.pointHoverBorderWidth = 2;
		set.pointHitRadius = 12;
		set.borderWidth = look.width;
		if ( type === 'area' ) {
			// A stack fills down to the series under it, so the fills don't overlap and mix.
			set.fill = config.stacked && index > 0 ? '-1' : 'origin';
		}
		if ( type === 'radar' ) {
			set.fill = true;
		} else if ( config.smooth ) {
			set.tension = 0.35;
		}
		return set;
	}

	function title( text, font, color ) {
		return { display: text !== '', text: text, font: font, color: color };
	}

	function scales( config, format, font, color, grid, rtl, look ) {
		var type = config.type;
		var numbers = { display: config.axisValues, font: font, color: color, callback: format, padding: 8 };
		var lines = { display: config.grid, color: grid, lineWidth: config.gridWidth, tickLength: 0 };
		// Chart.js dashes grid lines through the axis's border options. The values axis has no line of
		// its own: the grid is enough.
		var edge = { display: false, dash: look.dash ? [ look.dash, look.dash ] : [] };
		var limits = {};
		if ( config.min !== null ) {
			limits.min = config.min;
		}
		if ( config.max !== null ) {
			limits.max = config.max;
		}

		if ( ROUND[ type ] ) {
			return {};
		}
		if ( type === 'radar' ) {
			numbers.backdropColor = 'transparent';
			// The scale's numbers run up the first spoke, where the chart's own would land on them.
			numbers.display = config.axisValues && ! config.numbers;
			return {
				r: Object.assign( {
					beginAtZero: true,
					ticks: numbers,
					grid: lines,
					border: { dash: edge.dash },
					angleLines: { display: config.grid, color: grid, lineWidth: config.gridWidth },
					pointLabels: { display: config.axisLabels, font: font, color: color },
				}, limits ),
			};
		}

		var flat = type === 'bar' && config.horizontal;
		// The labels axis keeps its line: the base the bars stand on.
		var labels = { ticks: { display: config.axisLabels, font: font, color: color, padding: 8 }, grid: { display: config.grid && config.gridLabels, color: grid, lineWidth: config.gridWidth, tickLength: 0 }, border: { color: look.base, dash: edge.dash }, title: title( config.labelTitle, font, color ) };
		// A filled shape's size is its value, so it starts at zero. A line can zoom in on its range.
		var values = Object.assign( { beginAtZero: type !== 'line', ticks: numbers, grid: lines, border: edge, title: title( config.valueTitle, font, color ) }, limits );
		if ( config.stacked ) {
			labels.stacked = true;
			values.stacked = true;
		}
		// The start of a right-to-left page is its right side.
		if ( rtl ) {
			( flat ? values : labels ).reverse = true;
			( flat ? labels : values ).position = 'right';
		}
		return flat ? { x: values, y: labels } : { x: labels, y: values };
	}

	function fontText( font ) {
		return font.style + ' ' + font.weight + ' ' + font.size + 'px ' + font.family;
	}

	// Keeps space for the numbers past the tallest bar or point, which the scale can end exactly on.
	function numberRoom( config, format, font, rtl ) {
		if ( config.type === 'bar' && config.stacked ) {
			return {};
		}
		if ( config.type !== 'bar' || ! config.horizontal ) {
			return { top: font.size * 1.8 };
		}
		var ctx = pencil();
		var widest = 0;
		ctx.font = fontText( font );
		config.series.forEach( function ( series ) {
			series.values.forEach( function ( value ) {
				widest = value === null ? widest : Math.max( widest, ctx.measureText( format( value ) ).width );
			} );
		} );
		var room = {};
		room[ rtl ? 'left' : 'right' ] = widest + 8;
		return room;
	}

	function options( config, plot, draw, look ) {
		var style = getComputedStyle( plot );
		var color = style.color;
		var grid = getComputedStyle( plot.parentNode ).getPropertyValue( '--clad-chart-grid' ).trim() || look.rule;
		var rtl = style.direction === 'rtl';
		var format = formatter( config.number );
		var round = ROUND[ config.type ];
		var font = {
			family: style.fontFamily,
			size: parseFloat( style.fontSize ) || 12,
			weight: style.fontWeight,
			style: style.fontStyle,
		};
		var moving = draw.animate && config.animate && ! calm() && ! editing();

		var result = {
			responsive: true,
			maintainAspectRatio: false,
			animation: moving ? { duration: config.duration } : false,
			color: color,
			font: font,
			interaction: round || config.type === 'radar' ? { mode: 'nearest', intersect: true } : { mode: 'index', intersect: false },
			indexAxis: config.type === 'bar' && config.horizontal ? 'y' : 'x',
			scales: scales( config, format, font, color, grid, rtl, look ),
			plugins: {
				legend: { display: false },
				// A small card of the design's own, in the theme's font.
				tooltip: {
					enabled: config.tooltips,
					rtl: rtl,
					backgroundColor: look.tip,
					titleColor: look.tipInk,
					bodyColor: look.tipInk,
					borderColor: look.tipLine,
					borderWidth: 1,
					cornerRadius: look.tipRound,
					padding: 10,
					boxPadding: 4,
					titleFont: Object.assign( {}, font, { weight: 600 } ),
					bodyFont: font,
					usePointStyle: true,
					callbacks: {
						label: function ( item ) {
							return ( round ? item.label : item.dataset.label ) + ': ' + format( item.raw );
						},
						// The series' own colour, whatever the shape is filled or outlined with.
						labelColor: function ( item ) {
							var own = item.dataset.cladColours;
							own = Array.isArray( own ) ? own[ item.dataIndex ] : own;
							return { borderColor: own, backgroundColor: own, borderWidth: 0 };
						},
						labelPointStyle: function () {
							return { pointStyle: look.stroke || ! look.corner ? 'rectRounded' : 'circle', rotation: 0 };
						},
					},
				},
			},
		};
		if ( config.type === 'doughnut' ) {
			result.cutout = config.hole + '%';
		}
		if ( config.numbers && ! round && config.type !== 'radar' ) {
			result.layout = { padding: numberRoom( config, format, font, rtl ) };
		}
		if ( ! moving ) {
			result.transitions = { active: { animation: { duration: 0 } } };
		}
		return result;
	}

	/* ---------- Numbers on the chart ---------- */

	function percentText( value, total, number ) {
		var share = total ? ( Math.abs( value ) / total ) * 100 : 0;
		var text = number.decimals === null ? String( Math.round( share ) ) : share.toFixed( number.decimals );
		return text.replace( '.', number.point ) + '%';
	}

	// In a slice's middle, when the ring is wide enough and the slice long enough to hold it.
	function inSlice( element, box ) {
		var ring = element.outerRadius - element.innerRadius;
		var arc = element.circumference * ( element.outerRadius + element.innerRadius ) / 2;
		if ( ring < box.width || arc < box.height + box.width / 2 ) {
			return null;
		}
		var centre = element.getCenterPoint();
		return { x: centre.x, y: centre.y, inside: true };
	}

	// In a bar's middle, when the bar is big enough to hold it.
	function inBar( element, config, box ) {
		if ( config.horizontal ) {
			if ( box.width + 4 > Math.abs( element.x - element.base ) || box.height > element.height ) {
				return null;
			}
			return { x: ( element.x + element.base ) / 2, y: element.y, inside: true };
		}
		if ( box.width + 2 > element.width || box.height + 2 > Math.abs( element.y - element.base ) ) {
			return null;
		}
		return { x: element.x, y: ( element.y + element.base ) / 2, inside: true };
	}

	// Past a bar's end when the canvas has room, otherwise inside it. A stack's numbers are always inside.
	function onBar( chart, element, config, box ) {
		var area = chart.chartArea;
		if ( config.stacked ) {
			return inBar( element, config, box );
		}
		if ( config.horizontal ) {
			var axisOnRight = chart.scales.y.position === 'right';
			var across = element.x + ( element.x >= element.base ? 1 : -1 ) * ( box.width / 2 + 5 );
			if ( across + box.width / 2 > ( axisOnRight ? area.right : chart.width ) || across - box.width / 2 < ( axisOnRight ? 0 : area.left ) ) {
				return inBar( element, config, box );
			}
			return { x: across, y: element.y, inside: false };
		}
		var along = element.y + ( element.y <= element.base ? -1 : 1 ) * ( box.height / 2 + 4 );
		if ( along - box.height / 2 < 0 || along + box.height / 2 > area.bottom ) {
			return inBar( element, config, box );
		}
		return { x: element.x, y: along, inside: false };
	}

	function placeNumber( chart, element, config, box ) {
		if ( ROUND[ config.type ] ) {
			return inSlice( element, box );
		}
		if ( config.type === 'bar' ) {
			return onBar( chart, element, config, box );
		}
		return { x: element.x, y: element.y - box.height / 2 - 6, inside: false };
	}

	function overlaps( a, b ) {
		return a.x - a.width / 2 < b.x + b.width / 2 && b.x - b.width / 2 < a.x + a.width / 2 && a.y - a.height / 2 < b.y + b.height / 2 && b.y - b.height / 2 < a.y + a.height / 2;
	}

	// Whether a number past its own bar's end would sit on another bar, here or in the next labels.
	function crossesBar( chart, box, index, horizontal ) {
		return chart.data.datasets.some( function ( set, d ) {
			if ( ! chart.isDatasetVisible( d ) ) {
				return false;
			}
			var bars = chart.getDatasetMeta( d ).data;
			return [ index - 1, index, index + 1 ].some( function ( i ) {
				var bar = bars[ i ];
				if ( ! bar || set.data[ i ] === null ) {
					return false;
				}
				var rect = horizontal ?
					{ x: ( bar.x + bar.base ) / 2, y: bar.y, width: Math.abs( bar.x - bar.base ), height: bar.height } :
					{ x: bar.x, y: ( bar.y + bar.base ) / 2, width: bar.width, height: Math.abs( bar.y - bar.base ) };
				return overlaps( box, rect );
			} );
		} );
	}

	// Canvas text, so it's never read as HTML. A number with nowhere readable to go is left out: one
	// too big for its bar or slice, or landing on a bar or on a number already drawn. The first series
	// keeps its numbers, and the tooltip and the table still have the rest.
	function numbersPlugin( config, font, color, chosen ) {
		var format = formatter( config.number );
		return {
			id: 'cladNumbers',
			afterDatasetsDraw: function ( chart ) {
				var ctx = chart.ctx;
				var drawn = [];
				var height = font.size * 1.2;
				ctx.save();
				ctx.font = fontText( font );
				ctx.textAlign = 'center';
				ctx.textBaseline = 'middle';
				chart.data.datasets.forEach( function ( set, d ) {
					if ( ! chart.isDatasetVisible( d ) ) {
						return;
					}
					var total = 0;
					if ( ROUND[ config.type ] ) {
						set.data.forEach( function ( value, i ) {
							total += chart.getDataVisibility( i ) && value !== null ? Math.abs( value ) : 0;
						} );
					}
					chart.getDatasetMeta( d ).data.forEach( function ( element, i ) {
						var value = set.data[ i ];
						if ( value === null || ! chart.getDataVisibility( i ) ) {
							return;
						}
						var text = config.numbersAs === 'percent' && ROUND[ config.type ] ? percentText( value, total, config.number ) : format( value );
						var box = { width: ctx.measureText( text ).width, height: height };
						var at = placeNumber( chart, element, config, box );
						if ( ! at ) {
							return;
						}
						box.x = Math.max( box.width / 2, Math.min( chart.width - box.width / 2, at.x ) );
						box.y = at.y;
						if ( drawn.some( overlaps.bind( null, box ) ) || ( config.type === 'bar' && ! at.inside && crossesBar( chart, box, i, config.horizontal ) ) ) {
							return;
						}
						var fill = Array.isArray( set.backgroundColor ) ? set.backgroundColor[ i ] : set.backgroundColor;
						box.text = text;
						box.color = chosen || ( at.inside ? readableOn( fill ) : color );
						ctx.fillStyle = box.color;
						ctx.fillText( text, box.x, box.y );
						drawn.push( box );
					} );
				} );
				ctx.restore();
				chart.cladNumbers = drawn;
			},
		};
	}

	/* ---------- Legend ---------- */

	// The server prints the legend, so it takes its place before the chart is drawn and nothing moves.
	function legendButtons( plot ) {
		return Array.prototype.slice.call( plot.querySelectorAll( '.clad-chart__toggle' ) );
	}

	function bindLegend( buttons, chart, round ) {
		buttons.forEach( function ( button, i ) {
			button.addEventListener( 'click', function () {
				var shown;
				if ( round ) {
					chart.toggleDataVisibility( i );
					shown = chart.getDataVisibility( i );
				} else {
					shown = ! chart.isDatasetVisible( i );
					chart.setDatasetVisibility( i, shown );
				}
				button.setAttribute( 'aria-pressed', String( shown ) );
				chart.update();
			} );
		} );
	}

	/* ---------- Drawing ---------- */

	function fail( root ) {
		root.classList.add( 'is-failed' );
	}

	function drawChart( root, draw ) {
		if ( root.cladChart ) {
			return;
		}
		root.cladChart = true;
		if ( ! Library || ! /^4\./.test( String( Library.version ) ) ) {
			fail( root );
			return;
		}
		var config;
		try {
			config = JSON.parse( root.getAttribute( 'data-config' ) );
			var plot = root.querySelector( '.clad-chart__plot' );
			var styles = getComputedStyle( root );
			var colours = palette( styles );
			var look = design( styles );
			var buttons = legendButtons( plot );
			config.thick = thickEnough( config, root.querySelector( '.clad-chart__box' ) );
			var settings = options( config, plot, draw, look );
			var chart = new Library( root.querySelector( '.clad-chart__canvas' ), {
				type: config.type === 'area' ? 'line' : config.type,
				data: {
					labels: config.labels,
					datasets: config.series.map( function ( series, index ) {
						return dataset( series, index, config, colours, look );
					} ),
				},
				options: settings,
				plugins: config.numbers ? [ numbersPlugin( config, settings.font, settings.color, styles.getPropertyValue( '--clad-chart-number' ).trim() ) ] : [],
			} );
			bindLegend( buttons, chart, ROUND[ config.type ] );
			live.push( chart );
			// A web font arrives after the first drawing, which measured its stand-in.
			if ( document.fonts && document.fonts.status !== 'loaded' ) {
				document.fonts.ready.then( function () {
					if ( chart.canvas ) {
						chart.update( 'none' );
					}
				} );
			}
		} catch ( error ) {
			fail( root );
		}
	}

	// In the editor each change replaces the widget, and its old chart goes with it.
	function sweep() {
		live = live.filter( function ( chart ) {
			if ( chart.canvas && chart.canvas.isConnected ) {
				return true;
			}
			chart.destroy();
			return false;
		} );
		waiting = waiting.filter( function ( root ) {
			return root.isConnected;
		} );
	}

	function setup( root ) {
		if ( root.cladChartSeen ) {
			return;
		}
		root.cladChartSeen = true;
		sweep();
		if ( ! window.IntersectionObserver ) {
			drawChart( root, { animate: false } );
			return;
		}
		if ( ! observer ) {
			observer = new IntersectionObserver( function ( entries ) {
				entries.forEach( function ( entry ) {
					if ( entry.isIntersecting ) {
						observer.unobserve( entry.target );
						waiting = waiting.filter( function ( root ) {
							return root !== entry.target;
						} );
						drawChart( entry.target, { animate: true } );
					}
				} );
			}, { rootMargin: '100px 0px' } );
			// A chart the reader hasn't reached still prints.
			window.addEventListener( 'beforeprint', function () {
				waiting.splice( 0 ).forEach( function ( root ) {
					observer.unobserve( root );
					drawChart( root, { animate: false } );
				} );
			} );
		}
		waiting.push( root );
		observer.observe( root );
	}

	function init( scope ) {
		var root = scope || document;
		if ( root.matches && root.matches( '.clad-chart' ) ) {
			setup( root );
		}
		root.querySelectorAll( '.clad-chart' ).forEach( setup );
	}

	function hook() {
		window.elementorFrontend.hooks.addAction( 'frontend/element_ready/global', function ( $scope ) {
			init( $scope && $scope[ 0 ] );
		} );
	}

	function start() {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			hook();
		} else if ( window.jQuery ) {
			window.jQuery( window ).on( 'elementor/frontend/init', hook );
		}

		if ( document.readyState === 'loading' ) {
			document.addEventListener( 'DOMContentLoaded', function () {
				init();
			} );
		} else {
			init();
		}
	}

	// Deferred, the library always runs before this file. A plugin that holds scripts until the
	// visitor interacts (Flying Scripts) may let them all go at once, to run as each arrives: then
	// this small file can come first, and waits for the library's own file (at most 10 seconds).
	var file = document.getElementById( 'clad-vendor-chartjs-js' );
	var self = document.currentScript;
	if ( take( false ) ) {
		start();
	} else if ( ! file || ! ( file.async || ( self && self.async ) ) ) {
		take( true );
		start();
	} else {
		var started = false;
		var go = function () {
			if ( ! started ) {
				started = true;
				take( true );
				start();
			}
		};
		file.addEventListener( 'load', go );
		file.addEventListener( 'error', go );
		setTimeout( go, 10000 );
	}
} )();
