import { t as e } from "./DromedaryChart-B0BSbDmN.js";
import { t } from "./DromedarySave-CUFGC3OW.js";
import { AtriumIntegrationScreen as n, AtriumNoAccess as r, atriumStatus as i, integrationData as a, useAtriumIntegration as o, useHead as s } from "@refactor-circus/atrium";
import { UAlert as c, UDashboardNavbar as l, UDashboardPanel as u, UEmpty as d, USkeleton as f } from "@refactor-circus/atrium/ui";
import { Fragment as p, createBlock as m, createElementBlock as h, createElementVNode as g, createVNode as _, defineComponent as v, onMounted as y, openBlock as b, ref as x, renderList as S, shallowRef as C, unref as w, withCtx as T } from "vue";
import { useI18n as E } from "vue-i18n";
// src/pages/charts/index.vue?vue&type=script&setup=true&lang.ts
var D = {
	class: "space-y-4",
	"data-testid": "dromedary-charts-page"
}, O = {
	key: 4,
	class: "grid gap-4 lg:grid-cols-2",
	"data-testid": "dromedary-charts"
}, k = /* @__PURE__ */ v({
	__name: "index",
	setup(v) {
		let { t: k } = E(), { client: A } = o("dromedary"), j = C([]), M = C(null), N = x(!0);
		s({ title: () => k("dromedary.charts.title") });
		async function P() {
			if (A) {
				N.value = !0, M.value = null;
				try {
					j.value = a(await A.GET("/charts", { params: { query: { per_page: 100 } } })).data;
				} catch (e) {
					M.value = e;
				} finally {
					N.value = !1;
				}
			}
		}
		function F(e) {
			e.saved || (j.value = j.value.filter((t) => t.id !== e.id));
		}
		return y(() => void P()), (a, o) => {
			let s = l, v = r, y = c, x = f, C = d, E = n, A = u;
			return b(), m(A, null, {
				header: T(() => [_(s, { title: w(k)("dromedary.charts.title") }, null, 8, ["title"])]),
				body: T(() => [_(E, { "screen-key": "dromedary.charts" }, {
					default: T(() => [g("div", D, [("atriumStatus" in a ? a.atriumStatus : w(i))(w(M)) === 403 ? (b(), m(v, { key: 0 })) : w(M) ? (b(), m(y, {
						key: 1,
						color: "error",
						title: w(k)("dromedary.charts.load_failed"),
						"data-testid": "dromedary-charts-failed"
					}, null, 8, ["title"])) : w(N) && w(j).length === 0 ? (b(), m(x, {
						key: 2,
						class: "h-48"
					})) : w(j).length === 0 ? (b(), m(C, {
						key: 3,
						icon: "i-lucide-bookmark",
						title: w(k)("dromedary.charts.empty"),
						description: w(k)("dromedary.charts.empty_description"),
						"data-testid": "dromedary-charts-empty"
					}, null, 8, ["title", "description"])) : (b(), h("div", O, [(b(!0), h(p, null, S(w(j), (n) => (b(), m(e, {
						key: n.id,
						chart: n
					}, {
						actions: T(() => [_(t, {
							chart: n,
							onChanged: F
						}, null, 8, ["chart"])]),
						_: 2
					}, 1032, ["chart"]))), 128))]))])]),
					_: 1
				})]),
				_: 1
			});
		};
	}
});
export { k as default };
