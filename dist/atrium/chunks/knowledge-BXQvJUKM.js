import { AtriumIntegrationScreen as e, AtriumNoAccess as t, atriumStatus as n, integrationData as r, useAtriumIntegration as i, useHead as a } from "@refactor-circus/atrium";
import { UAlert as o, UButton as s, UCard as c, UDashboardNavbar as l, UDashboardPanel as u, USkeleton as d } from "@refactor-circus/atrium/ui";
import { Fragment as f, createBlock as p, createElementBlock as m, createElementVNode as h, createTextVNode as g, createVNode as _, defineComponent as v, onMounted as y, openBlock as b, ref as x, renderList as S, shallowRef as C, toDisplayString as w, unref as T, withCtx as E } from "vue";
import { useI18n as D } from "vue-i18n";
// src/pages/knowledge/index.vue?vue&type=script&setup=true&lang.ts
var O = {
	key: 4,
	class: "space-y-2",
	"data-testid": "dromedary-sources"
}, k = { class: "text-sm text-muted" }, A = { class: "flex flex-wrap items-center justify-between gap-3" }, j = { class: "font-medium" }, M = /* @__PURE__ */ v({
	__name: "index",
	setup(v) {
		let { t: M } = D(), { client: N } = i("dromedary"), P = C([]), F = C(null), I = x(!0);
		return a({ title: () => M("dromedary.knowledge.title") }), y(async () => {
			try {
				P.value = N ? r(await N.GET("/sources")).data : [];
			} catch (e) {
				F.value = e;
			} finally {
				I.value = !1;
			}
		}), (r, i) => {
			let a = l, v = t, y = o, x = d, C = s, D = c, N = e, L = u;
			return b(), p(L, null, {
				header: E(() => [_(a, { title: T(M)("dromedary.knowledge.title") }, null, 8, ["title"])]),
				body: E(() => [_(N, { "screen-key": "dromedary.sources" }, {
					default: E(() => [("atriumStatus" in r ? r.atriumStatus : T(n))(T(F)) === 403 ? (b(), p(v, { key: 0 })) : T(F) ? (b(), p(y, {
						key: 1,
						color: "error",
						title: T(M)("dromedary.knowledge.load_failed"),
						"data-testid": "dromedary-sources-failed"
					}, null, 8, ["title"])) : T(I) ? (b(), p(x, {
						key: 2,
						class: "h-24"
					})) : T(P).length === 0 ? (b(), p(y, {
						key: 3,
						color: "neutral",
						variant: "subtle",
						icon: "i-lucide-database",
						title: T(M)("dromedary.ask.no_sources"),
						"data-testid": "dromedary-sources-empty"
					}, null, 8, ["title"])) : (b(), m("div", O, [h("p", k, w(T(M)("dromedary.knowledge.sources")), 1), (b(!0), m(f, null, S(T(P), (e) => (b(), p(D, {
						key: e.key,
						"data-testid": `dromedary-source-${e.key}`
					}, {
						default: E(() => [h("div", A, [h("p", j, w(e.label), 1), _(C, {
							to: `/dromedary/knowledge/${e.key}`,
							color: "neutral",
							variant: "subtle",
							"trailing-icon": "i-lucide-arrow-right",
							"data-testid": "dromedary-source-open"
						}, {
							default: E(() => [g(w(T(M)("dromedary.knowledge.manage")), 1)]),
							_: 1
						}, 8, ["to"])])]),
						_: 2
					}, 1032, ["data-testid"]))), 128))]))]),
					_: 1
				})]),
				_: 1
			});
		};
	}
});
export { M as default };
