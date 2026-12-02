const { createElementBlock: e, createStaticVNode: t, openBlock: n } = window.__invoiceshelf_vue;
//#region \0plugin-vue:export-helper
var r = (e, t) => {
	let n = e.__vccOpts || e;
	for (let [e, r] of t) n[e] = r;
	return n;
}, i = {}, a = { class: "space-y-4" };
function o(r, i) {
	return n(), e("section", a, [...i[0] ||= [t("<h1 class=\"text-2xl font-semibold text-heading\">Payment Gateway Manager</h1><div class=\"max-w-xl space-y-3 rounded-xl border border-line-default bg-surface p-5\"><h2 class=\"text-lg font-semibold text-heading\">Culqi test checkout</h2><p class=\"text-sm text-muted\"> Test invoice payments in PEN using the mobile-wallet QR option for Yape and Plin. </p><p class=\"text-sm text-muted\"> Configure the test merchant on the server and generate a checkout link for a sent invoice. </p><a class=\"inline-block text-sm font-medium text-primary-500 underline\" href=\"https://github.com/AnonymousWebHacker/Payment-Gateway-Manager#try-the-culqi-sandbox\"> View setup instructions </a></div>", 2)]]);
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
