import { t as e } from "./DromedaryChart-ChV5Qf1r.js";
import { AtriumIntegrationScreen as t, AtriumNoAccess as n, atriumStatus as r, integrationData as i, navigateTo as a, useAtriumIntegration as o, useHead as s } from "@refactor-circus/atrium";
import { UAlert as c, UButton as l, UDashboardNavbar as u, UDashboardPanel as d, UEmpty as f, USkeleton as p } from "@refactor-circus/atrium/ui";
import { Fragment as m, computed as h, createBlock as g, createCommentVNode as _, createElementBlock as v, createTextVNode as y, createVNode as b, defineComponent as x, openBlock as S, ref as C, renderList as w, shallowRef as T, toDisplayString as E, unref as D, watch as O, withCtx as k } from "vue";
import { useI18n as A } from "vue-i18n";
import { useRoute as j } from "vue-router";
// src/pages/dashboards/[dashboard].vue?vue&type=script&setup=true&lang.ts
var M = {
	key: 5,
	class: "grid gap-4 lg:grid-cols-2",
	"data-testid": "dromedary-dashboard"
}, N = /* @__PURE__ */ x({
	__name: "[dashboard]",
	setup(x) {
		let N = j(), { t: P } = A(), { client: F } = o("dromedary"), I = h(() => String(N.params.dashboard)), L = T(null), R = T(null), z = C(!0), B = h(() => r(R.value)), V = h(() => L.value?.name ?? P("dromedary.dashboard.title")), H = h(() => L.value?.charts ?? []);
		async function U() {
			if (F) {
				z.value = !0, R.value = null;
				try {
					L.value = i(await F.GET("/dashboards/{dashboard}", { params: { path: { dashboard: I.value } } })).data;
				} catch (e) {
					L.value = null, R.value = e;
				} finally {
					z.value = !1;
				}
			}
		}
		async function W(e) {
			if (F) try {
				L.value = i(await F.DELETE("/dashboards/{dashboard}/charts/{chart}", { params: { path: {
					dashboard: I.value,
					chart: e
				} } })).data;
			} catch (e) {
				R.value = e;
			}
		}
		async function G() {
			if (F) try {
				i(await F.DELETE("/dashboards/{dashboard}", { params: { path: { dashboard: I.value } } })), await a("/dromedary/dashboards");
			} catch (e) {
				R.value = e;
			}
		}
		return O(I, () => void U(), { immediate: !0 }), s({ title: () => V.value }), (r, i) => {
			let a = l, o = u, s = n, h = c, x = p, C = f, T = t, O = d;
			return S(), g(O, null, {
				header: k(() => [b(o, { title: D(V) }, {
					leading: k(() => [b(a, {
						to: "/dromedary/dashboards",
						icon: "i-lucide-arrow-left",
						color: "neutral",
						variant: "ghost",
						"aria-label": D(P)("dromedary.back")
					}, null, 8, ["aria-label"])]),
					right: k(() => [D(L) ? (S(), g(a, {
						key: 0,
						icon: "i-lucide-trash-2",
						color: "neutral",
						variant: "ghost",
						"data-testid": "dromedary-dashboard-delete",
						onClick: G
					}, {
						default: k(() => [y(E(D(P)("dromedary.dashboard.delete")), 1)]),
						_: 1
					})) : _("", !0)]),
					_: 1
				}, 8, ["title"])]),
				body: k(() => [b(T, {
					"screen-key": "dromedary.dashboard",
					record: D(I)
				}, {
					default: k(() => [D(B) === 403 ? (S(), g(s, { key: 0 })) : D(B) === 404 ? (S(), g(h, {
						key: 1,
						color: "neutral",
						variant: "subtle",
						icon: "i-lucide-search-x",
						title: D(P)("dromedary.dashboard.not_found"),
						"data-testid": "dromedary-dashboard-not-found"
					}, null, 8, ["title"])) : D(R) ? (S(), g(h, {
						key: 2,
						color: "error",
						title: D(P)("dromedary.dashboard.load_failed"),
						"data-testid": "dromedary-dashboard-failed"
					}, null, 8, ["title"])) : D(z) && !D(L) ? (S(), g(x, {
						key: 3,
						class: "h-40"
					})) : D(H).length === 0 ? (S(), g(C, {
						key: 4,
						icon: "i-lucide-chart-column",
						title: D(P)("dromedary.dashboard.empty"),
						description: D(P)("dromedary.dashboard.empty_description"),
						"data-testid": "dromedary-dashboard-empty"
					}, null, 8, ["title", "description"])) : (S(), v("div", M, [(S(!0), v(m, null, w(D(H), (t) => (S(), g(e, {
						key: t.id,
						chart: t
					}, {
						actions: k(() => [b(a, {
							size: "sm",
							color: "neutral",
							variant: "ghost",
							icon: "i-lucide-pin-off",
							"data-testid": "dromedary-chart-unpin",
							onClick: (e) => W(t.id)
						}, {
							default: k(() => [y(E(D(P)("dromedary.dashboard.unpin")), 1)]),
							_: 1
						}, 8, ["onClick"])]),
						_: 2
					}, 1032, ["chart"]))), 128))]))]),
					_: 1
				}, 8, ["record"])]),
				_: 1
			});
		};
	}
});
export { N as default };
