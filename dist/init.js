const { createElementBlock: e, createElementVNode: t, openBlock: n } = window.__invoiceshelf_vue;
//#region \0plugin-vue:export-helper
var r = (e, t) => {
	let n = e.__vccOpts || e;
	for (let [e, r] of t) n[e] = r;
	return n;
}, i = {}, a = { class: "space-y-4" };
function o(r, i) {
	return n(), e("section", a, [...i[0] ||= [t("h1", { class: "text-2xl font-semibold text-heading" }, "Payment Gateway Manager", -1), t("p", { class: "text-sm text-muted" }, "No payment gateway integrations are available yet.", -1)]]);
}
var s = /*#__PURE__*/ r(i, [["render", o]]);
//#endregion
//#region resources/js/init.ts
window.InvoiceShelf.booting((e, t, n) => {
	n.registerPage({
		id: "dashboard",
		module: "payment-gateway-manager",
		path: "dashboard",
		component: s,
		meta: { title: "Payment Gateway Manager" }
	});
});
//#endregion
