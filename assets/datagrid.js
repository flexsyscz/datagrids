import naja from "naja/dist/Naja";

function getCountElement(root) {
	// #numberOfSelectedRows is a fallback for PHP package < 2.1.1
	return root.querySelector('.datagrid-selected-count, #numberOfSelectedRows')
}

function getCount(root) {
	const count = getCountElement(root)
	return count ? (parseInt(count.textContent, 10) || 0) : 0
}

function setCount(root, value) {
	const count = getCountElement(root)
	if (count) {
		count.textContent = Math.max(0, value).toString()
	}

	root.querySelectorAll('.process-selection-btn').forEach((processSelectionBtn) => {
		processSelectionBtn.classList.toggle('disabled', value <= 0)
	})
}

function reportError(err) {
	console.error('[datagrid]', err)
}

export default function () {
	document.querySelectorAll('.datagrid:not([data-initialized])').forEach((datagrid) => {
		setCount(datagrid, getCount(datagrid))

		datagrid.querySelectorAll('[id^="_dgRow_"]').forEach((checkbox) => {
			checkbox.addEventListener('change', () => {
				const url = checkbox.dataset.fxsUrl
				if (!url) {
					return
				}

				naja.makeRequest('POST', url, {state: checkbox.checked}, {history: false}).then((payload) => {
					const root = checkbox.closest('.datagrid')
					const row = checkbox.closest('tr')

					row?.classList.toggle('table-success', !!payload.selected)
					setCount(root, getCount(root) + (payload.selected ? 1 : -1))
				}).catch(reportError)
			})
		})

		datagrid.querySelector('[id^="_dgAllRows_"]')?.addEventListener('change', (e) => {
			const input = e.currentTarget
			const url = input.dataset.fxsUrl
			if (!url) {
				return
			}

			naja.makeRequest('POST', url, {state: input.checked}, {history: false}).then((payload) => {
				const root = input.closest('.datagrid')
				const selected = (parseInt(payload.count, 10) || 0) > 0

				setCount(root, parseInt(payload.count, 10) || 0)

				root.querySelectorAll('tbody tr').forEach((row) => {
					const checkbox = row.querySelector('[id^="_dgRow_"]')
					if (!checkbox) {
						return
					}

					checkbox.checked = selected
					row.classList.toggle('table-success', selected)
				})
			}).catch(reportError)
		})

		datagrid.dataset.initialized = "true"
	})
}
