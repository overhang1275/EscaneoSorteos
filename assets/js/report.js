//DOM HTML
const btn_logout = document.getElementById("logout");
const printReport = document.getElementById("printReport");
if (printReport) {
	printReport.addEventListener("click", () => window.print());
}
//evento menu burger
document.addEventListener("DOMContentLoaded", () => {
	// Get all "navbar-burger" elements
	const $navbarBurgers = Array.prototype.slice.call(
		document.querySelectorAll(".navbar-burger"),
		0
	);
	// Check if there are any navbar burgers
	if ($navbarBurgers.length > 0) {
		// Add a click event on each of them
		$navbarBurgers.forEach((el) => {
			el.addEventListener("click", () => {
				// Get the target from the "data-target" attribute
				const target = el.dataset.target;
				const $target = document.getElementById(target);

				// Toggle the "is-active" class on both the "navbar-burger" and the "navbar-menu"
				el.classList.toggle("is-active");
				$target.classList.toggle("is-active");
			});
		});
	}
});

btn_logout.addEventListener("click", async () => {
	const res = await axios.post(btn_logout.dataset.logoutUrl);
	if (res.data.includes("Saliendo")) {
			window.location.replace(btn_logout.dataset.loginUrl);
	}
});

const auditToggle = document.getElementById("auditToggle");
if (auditToggle) {
	const auditDownload = document.getElementById("auditDownload");
	const auditPanel = document.getElementById("auditPanel");
	const auditSearch = document.getElementById("auditSearch");
	const auditList = document.getElementById("auditList");
	const auditItems = Array.from(auditList.querySelectorAll("[data-wallet]"));
	const auditResults = document.getElementById("auditResults");
	const auditEmpty = document.getElementById("auditEmpty");
	const auditPagination = document.getElementById("auditPagination");
	const auditPage = document.getElementById("auditPage");
	const auditPrevious = document.getElementById("auditPrevious");
	const auditNext = document.getElementById("auditNext");
	const pageSize = 25;
	let currentPage = 0;

	function renderAuditPage() {
		const query = auditSearch.value.trim().toLocaleLowerCase("es");
		const matches = auditItems.filter((item) =>
			item.dataset.wallet.toLocaleLowerCase("es").includes(query)
		);
		const pageCount = Math.ceil(matches.length / pageSize);
		currentPage = Math.min(currentPage, Math.max(pageCount - 1, 0));
		const firstIndex = currentPage * pageSize;
		const visibleItems = new Set(matches.slice(firstIndex, firstIndex + pageSize));

		auditItems.forEach((item) => {
			item.hidden = !visibleItems.has(item);
		});
		auditList.hidden = matches.length === 0;
		auditEmpty.hidden = matches.length > 0;
		auditPagination.hidden = pageCount <= 1;
		auditPrevious.disabled = currentPage === 0;
		auditNext.disabled = currentPage >= pageCount - 1;
		auditPage.textContent = pageCount > 0
			? `Página ${currentPage + 1} de ${pageCount}`
			: "Página 0 de 0";
		auditResults.textContent = matches.length > 0
			? `Mostrando ${firstIndex + 1}–${Math.min(firstIndex + pageSize, matches.length)} de ${matches.length} carteras`
			: "0 carteras coinciden con la búsqueda.";
	}

	auditDownload.addEventListener("click", () => {
		const contents = `${auditItems.map((item) => item.dataset.wallet).join("\n")}\n`;
		const file = new Blob([contents], { type: "text/plain;charset=utf-8" });
		const url = URL.createObjectURL(file);
		const link = document.createElement("a");
		link.href = url;
		link.download = "carteras-faltantes.txt";
		link.hidden = true;
		document.body.appendChild(link);
		link.click();
		link.remove();
		window.setTimeout(() => URL.revokeObjectURL(url), 1000);
	});

	auditToggle.addEventListener("click", () => {
		const expanded = auditToggle.getAttribute("aria-expanded") !== "true";
		auditToggle.setAttribute("aria-expanded", String(expanded));
		auditPanel.hidden = !expanded;
		auditToggle.querySelector("span").textContent = expanded ? "Ocultar carteras" : "Ver carteras";
		if (expanded) auditSearch.focus();
	});

	auditSearch.addEventListener("input", () => {
		currentPage = 0;
		renderAuditPage();
	});
	auditPrevious.addEventListener("click", () => {
		currentPage -= 1;
		renderAuditPage();
	});
	auditNext.addEventListener("click", () => {
		currentPage += 1;
		renderAuditPage();
	});

	renderAuditPage();
}
