(() => {
	'use strict';

	const { blocks, labels, mapPreviewUrl } = window.BaiGlassBlocks;
	const { registerBlockType } = wp.blocks;
	const { InnerBlocks, RichText, useBlockProps } = wp.blockEditor;
	const { Button, Modal, SelectControl, TextControl, ToggleControl } = wp.components;
	const { createElement: h, useEffect, useRef, useState } = wp.element;

	function blockShell(name, children, variant = '') {
		return h('div', useBlockProps({ className: ('bai-editor-block ' + variant).trim() }), [
			h('strong', { className: 'bai-editor-heading', key: 'heading' }, blocks[name].title),
			...children,
		]);
	}

	function editMessage(name, { attributes, setAttributes }) {
		const isFold = name === 'fold';
		const type = attributes.type || 'warning';
		return blockShell(name, [
			!isFold && h(SelectControl, {
				key: 'noticeType', label: labels.noticeType, value: type,
				options: Object.entries(labels.noticeTypes).map(([value, label]) => ({ value, label })),
				onChange: type => setAttributes({ type }),
			}),
			h(TextControl, {
				key: 'title', label: labels.title, value: attributes.title,
				placeholder: isFold ? labels.foldTitle : labels.noticeTypes[type],
				onChange: title => setAttributes({ title }),
			}),
			isFold && h(ToggleControl, {
				key: 'open', label: labels.open, checked: attributes.open,
				onChange: open => setAttributes({ open }),
			}),
			h(InnerBlocks, { key: 'content' }),
		], isFold ? '' : 'bai-editor-notice notice-level-' + type);
	}

	function editTable({ attributes, setAttributes }) {
		const { rows, header, hover } = attributes;
		const width = rows[0]?.length || 1;
		const actions = [
			[labels.addRow, () => [...rows, Array(width).fill('')]],
			[labels.addColumn, () => rows.map(row => [...row, ''])],
			[labels.removeRow, () => rows.slice(0, -1), rows.length <= 1],
			[labels.removeColumn, () => rows.map(row => row.slice(0, -1)), width <= 1],
		];
		function renderRow(row, rowIndex, head) {
			return h('tr', { key: rowIndex }, row.map((value, columnIndex) =>
				h(head ? 'th' : 'td', { key: columnIndex, scope: head ? 'col' : undefined },
					h(RichText, {
						tagName: 'div', value, multiline: false, allowedFormats: ['core/bold', 'core/italic', 'core/link', 'core/code'],
						'aria-label': labels.cell.replace('%1$d', rowIndex + 1).replace('%2$d', columnIndex + 1),
						onChange: nextValue => setAttributes({
							rows: rows.map((oldRow, i) => i === rowIndex
								? oldRow.map((cell, j) => j === columnIndex ? nextValue : cell)
								: oldRow),
						}),
					})
				)
			));
		}
		return blockShell('table', [
			h(ToggleControl, { key: 'head', label: labels.header, checked: header, onChange: next => setAttributes({ header: next }) }),
			h(ToggleControl, { key: 'hover', label: labels.hover, checked: hover, onChange: next => setAttributes({ hover: next }) }),
			h('div', { className: 'bai-editor-scroll', key: 'table' },
				h('table', null,
					header && rows.length > 0 && h('thead', null, renderRow(rows[0], 0, true)),
					h('tbody', null, rows.slice(header ? 1 : 0).map((row, i) => renderRow(row, i + (header ? 1 : 0), false)))
				)
			),
			h('div', { className: 'bai-editor-actions', key: 'buttons' }, actions.map(([label, update, disabled]) =>
				h(Button, { key: label, variant: 'secondary', disabled, onClick: () => setAttributes({ rows: update() }) }, label)
			)),
		]);
	}

	function editProgress({ attributes, setAttributes }) {
		return blockShell('progress', [
			h(TextControl, {
				key: 'value', label: labels.percent, type: 'number', min: 0, max: 100, step: 'any',
				value: attributes.value,
				onChange: value => setAttributes({ value: Math.min(100, Math.max(0, Number(value) || 0)) }),
			}),
			h('progress', { key: 'preview', 'aria-label': labels.percent, max: 100, value: attributes.value }),
			h('span', { key: 'text' }, ' ' + attributes.value + '%'),
		]);
	}

	function editCard(name, { attributes, setAttributes }) {
		const fields = name === 'github'
			? [['author', labels.owner], ['project', labels.repository], ['gateway', labels.gateway, 'url']]
			: [['url', labels.url, 'url']];
		return blockShell(name, fields.map(([key, label, type]) => h(TextControl, {
			key, label, type: type || 'text', value: attributes[key],
			onChange: value => setAttributes({ [key]: value }),
		})));
	}

	function MapAreaPicker({ bounds, onChange, close }) {
		const area = useRef(null);
		const callback = useRef(onChange);
		callback.current = onChange;
		useEffect(() => {
			const attach = () => window.baiglassMapAreaPicker(area.current, bounds, next => callback.current(next));
			let cleanup;
			if (window.baiglassMapAreaPicker) cleanup = attach();
			else window.addEventListener('baiglass-map-ready', attachWhenReady);
			function attachWhenReady() { cleanup = attach(); }
			return () => {
				window.removeEventListener('baiglass-map-ready', attachWhenReady);
				cleanup?.();
			};
		}, []);
		return h(Modal, { title: labels.mapRegion, className: 'bai-map-area-dialog', onRequestClose: close },
			h('p', null, labels.mapRegionHelp),
			h('div', { ref: area, className: 'bai-map-canvas bai-map-area-canvas', role: 'region', 'aria-label': labels.mapRegion }),
			h(Button, { variant: 'primary', onClick: close }, labels.mapDone)
		);
	}

	function LiveMapPreview({ attributes, setAttributes }) {
		const serialized = JSON.stringify(attributes);
		const iframe = useRef(null);
		const observer = useRef(null);
		const request = useRef(0);
		const cancelRequest = useRef(null);
		const [query, setQuery] = useState(serialized);
		const [status, setStatus] = useState('');
		useEffect(() => {
			const timer = setTimeout(() => setQuery(serialized), 300);
			return () => clearTimeout(timer);
		}, [serialized]);
		useEffect(() => () => {
			observer.current?.disconnect();
			cancelRequest.current?.();
		}, []);
		function resizePreview() {
			observer.current?.disconnect();
			const body = iframe.current.contentDocument?.body;
			if (!body) return;
			const resize = () => { iframe.current.style.height = Math.min(620, Math.max(180, body.scrollHeight)) + 'px'; };
			observer.current = new ResizeObserver(resize);
			observer.current.observe(body);
			resize();
		}
		function saveStartingPosition() {
			const frame = iframe.current;
			const previewWindow = frame?.contentWindow;
			if (!previewWindow) {
				setStatus(labels.mapViewWait);
				return;
			}
			cancelRequest.current?.();
			const editorWindow = frame.ownerDocument.defaultView;
			const origin = new URL(frame.src).origin;
			const id = ++request.current;
			const timeout = editorWindow.setTimeout(() => {
				cleanup();
				setStatus(labels.mapViewWait);
			}, 1500);
			function cleanup() {
				editorWindow.clearTimeout(timeout);
				editorWindow.removeEventListener('message', receiveView);
				cancelRequest.current = null;
			}
			function receiveView(event) {
				const message = event.data;
				if (event.source !== previewWindow || event.origin !== origin || message?.type !== 'baiglass-map-view' || message.request !== id) return;
				cleanup();
				const view = message.view;
				if (!Array.isArray(view) || view.length !== 3 || !view.every(Number.isFinite)) {
					setStatus(labels.mapViewWait);
					return;
				}
				setAttributes({ initialView: view.map(value => Number(value.toFixed(6))) });
				setStatus(labels.mapViewSaved);
			}
			cancelRequest.current = cleanup;
			editorWindow.addEventListener('message', receiveView);
			previewWindow.postMessage({ type: 'baiglass-read-map-view', request: id }, origin);
		}
		return h('div', { className: 'bai-editor-map-preview' },
			h('strong', null, labels.mapPreview),
			h('iframe', { ref: iframe, title: labels.mapPreview, onLoad: resizePreview,
				src: mapPreviewUrl + '&options=' + encodeURIComponent(query),
			}),
			h('div', { className: 'bai-editor-actions' },
				h(Button, { type: 'button', variant: 'secondary', onClick: saveStartingPosition }, labels.mapUseView),
				attributes.initialView?.length > 0 && h(Button, { type: 'button', variant: 'tertiary', onClick: () => {
					setAttributes({ initialView: [] });
					setStatus('');
				} }, labels.mapResetView),
			),
			status && h('span', { role: 'status' }, status)
		);
	}

	function editMap({ attributes, setAttributes }) {
		const [picking, setPicking] = useState(false);
		const { bounds, region, freePan, showMarkers, showList, street, height, width, view, switchView, markerColorMode, markerColor } = attributes;
		const toggle = (name, label, checked) => h(ToggleControl, {
			key: name, label, checked, onChange: value => setAttributes({ [name]: value }),
		});
		return blockShell('map', [
			h(Button, { key: 'pick', variant: 'secondary', onClick: () => setPicking(true) }, labels.mapRegion),
			(bounds.length > 0 || region) && h(Button, {
				key: 'clear', variant: 'tertiary', onClick: () => setAttributes({ bounds: [], region: '' }),
			}, labels.mapClear),
			bounds.length > 0 && h('p', { key: 'bounds' }, bounds.join(', ')),
			!bounds.length && region && h('p', { key: 'region' }, region),
			picking && h(MapAreaPicker, {
				key: 'area', bounds, close: () => setPicking(false),
				onChange: bounds => setAttributes({ bounds, region: '' }),
			}),
			toggle('freePan', labels.mapFreePan, freePan),
			toggle('showMarkers', labels.mapShowMarkers, showMarkers),
			showMarkers && toggle('showList', labels.mapShowList, showList),
			showMarkers && h(SelectControl, {
				key: 'markerColorMode', label: labels.mapMarkerColor, value: markerColorMode,
				options: [
					{ value: 'primary', label: labels.mapColorPrimary },
					{ value: 'accent', label: labels.mapColorAccent },
					{ value: 'custom', label: labels.mapColorCustom },
				],
				onChange: markerColorMode => setAttributes({
					markerColorMode, markerColor: markerColor || (markerColorMode === 'custom' ? '#146a64' : ''),
				}),
			}),
			showMarkers && markerColorMode === 'custom' && h(TextControl, {
				key: 'markerColor', label: labels.mapColorCustom, type: 'color', value: markerColor || '#146a64',
				onChange: markerColor => setAttributes({ markerColor }),
			}),
			toggle('street', labels.mapStreet, street),
			h(SelectControl, { key: 'view', label: labels.mapView, value: view, onChange: view => setAttributes({ view }), options: [
				{ label: '2D', value: '2d' }, { label: '3D', value: '3d' },
			] }),
			toggle('switchView', labels.mapSwitch, switchView),
			h(TextControl, { key: 'width', label: labels.mapWidth, type: 'number', min: 1, max: 2400, value: width || '',
				onChange: width => setAttributes({ width: Number(width) || 0 }),
			}),
			h(TextControl, { key: 'height', label: labels.mapHeight, type: 'number', min: 200, max: 800, value: height,
				onChange: height => setAttributes({ height: Number(height) || 350 }),
			}),
			mapPreviewUrl && h(LiveMapPreview, { key: 'preview', attributes, setAttributes }),
		], 'bai-editor-map');
	}

	const editors = {
		table: editTable,
		fold: props => editMessage('fold', props),
		warning: props => editMessage('warning', props),
		progress: editProgress,
		github: props => editCard('github', props),
		post: props => editCard('post', props),
		map: editMap,
		ad: () => blockShell('ad', [h('p', { key: 'help' }, labels.adHelp)]),
	};

	for (const [name, definition] of Object.entries(blocks)) {
		registerBlockType('baiglass/' + name, {
			...definition,
			apiVersion: 3,
			edit: editors[name],
			save: name === 'fold' || name === 'warning' ? () => h(InnerBlocks.Content) : () => null,
		});
	}
})();
