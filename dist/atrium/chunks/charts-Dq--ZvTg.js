import { t as e } from "./DromedaryChart-BC3JJsF-.js";
import { a as t } from "./api-9hThodI7.js";
import { t as n } from "./DromedarySave-Clscp5Go.js";
import { AtriumIntegrationScreen as r, AtriumNoAccess as i, atriumStatus as a, integrationData as o, useAtriumIntegration as s, useHead as c } from "@refactor-circus/atrium";
import { UAlert as l, UBadge as u, UButton as d, UDashboardNavbar as f, UDashboardPanel as p, UEmpty as m, UInput as h, USkeleton as g } from "@refactor-circus/atrium/ui";
import { Fragment as _, createBlock as v, createCommentVNode as y, createElementBlock as b, createElementVNode as x, createVNode as S, defineComponent as C, isRef as w, onMounted as T, openBlock as E, ref as D, renderList as O, shallowRef as k, unref as A, withCtx as j, withKeys as M } from "vue";
import { useI18n as N } from "vue-i18n";
// src/components/DromedaryRename.vue?vue&type=script&setup=true&lang.ts
var P = ["data-testid"], F = /* @__PURE__ */ C({
	__name: "DromedaryRename",
	props: { chart: {} },
	emits: ["changed"],
	setup(e, { emit: n }) {
		let r = e, i = n, { t: a } = N(), { client: c } = s("dromedary"), l = D(!1), f = D(r.chart.title), p = D(!1), m = D(null);
		function g() {
			f.value = r.chart.title, m.value = null, l.value = !0;
		}
		async function x() {
			if (c && f.value.trim() !== "") {
				p.value = !0, m.value = null;
				try {
					i("changed", o(await c.PATCH("/charts/{chart}", {
						params: { path: { chart: r.chart.id } },
						body: { title: f.value.trim() }
					})).data), l.value = !1;
				} catch (e) {
					m.value = t(e) ?? a("dromedary.answer.action_failed");
				} finally {
					p.value = !1;
				}
			}
		}
		return (t, n) => {
			let r = h, i = d, o = u;
			return E(), b("div", {
				class: "flex flex-wrap items-center gap-2",
				"data-testid": `dromedary-rename-${e.chart.id}`
			}, [A(l) ? (E(), b(_, { key: 0 }, [
				S(r, {
					modelValue: A(f),
					"onUpdate:modelValue": n[0] ||= (e) => w(f) ? f.value = e : null,
					size: "sm",
					class: "w-56",
					"aria-label": A(a)("dromedary.chart.rename"),
					"data-testid": "dromedary-rename-title",
					onKeydown: M(x, ["enter"])
				}, null, 8, ["modelValue", "aria-label"]),
				S(i, {
					size: "sm",
					icon: "i-lucide-check",
					loading: A(p),
					"aria-label": A(a)("dromedary.chart.rename_save"),
					"data-testid": "dromedary-rename-save",
					onClick: x
				}, null, 8, ["loading", "aria-label"]),
				S(i, {
					size: "sm",
					color: "neutral",
					variant: "ghost",
					icon: "i-lucide-x",
					"aria-label": A(a)("dromedary.chart.rename_cancel"),
					"data-testid": "dromedary-rename-cancel",
					onClick: n[1] ||= () => {
						l.value = !1;
					}
				}, null, 8, ["aria-label"]),
				A(m) ? (E(), v(o, {
					key: 0,
					color: "error",
					variant: "subtle",
					label: A(m),
					"data-testid": "dromedary-rename-failed"
				}, null, 8, ["label"])) : y("", !0)
			], 64)) : (E(), v(i, {
				key: 1,
				size: "sm",
				color: "neutral",
				variant: "ghost",
				icon: "i-lucide-pencil",
				"aria-label": A(a)("dromedary.chart.rename"),
				"data-testid": "dromedary-rename-start",
				onClick: g
			}, null, 8, ["aria-label"]))], 8, P);
		};
	}
}), I = {
	class: "space-y-4",
	"data-testid": "dromedary-charts-page"
}, L = {
	key: 4,
	class: "grid gap-4 lg:grid-cols-2",
	"data-testid": "dromedary-charts"
}, R = /* @__PURE__ */ C({
	__name: "index",
	setup(t) {
		let { t: u } = N(), { client: d } = s("dromedary"), h = k([]), y = k(null), C = D(!0);
		c({ title: () => u("dromedary.charts.title") });
		async function w() {
			if (d) {
				C.value = !0, y.value = null;
				try {
					h.value = o(await d.GET("/charts", { params: { query: { per_page: 100 } } })).data;
				} catch (e) {
					y.value = e;
				} finally {
					C.value = !1;
				}
			}
		}
		function M(e) {
			e.saved || (h.value = h.value.filter((t) => t.id !== e.id));
		}
		function P(e) {
			h.value = h.value.map((t) => t.id === e.id ? {
				...t,
				title: e.title
			} : t);
		}
		return T(() => void w()), (t, o) => {
			let s = f, c = i, d = l, w = g, T = m, D = r, k = p;
			return E(), v(k, null, {
				header: j(() => [S(s, { title: A(u)("dromedary.charts.title") }, null, 8, ["title"])]),
				body: j(() => [S(D, { "screen-key": "dromedary.charts" }, {
					default: j(() => [x("div", I, [("atriumStatus" in t ? t.atriumStatus : A(a))(A(y)) === 403 ? (E(), v(c, { key: 0 })) : A(y) ? (E(), v(d, {
						key: 1,
						color: "error",
						title: A(u)("dromedary.charts.load_failed"),
						"data-testid": "dromedary-charts-failed"
					}, null, 8, ["title"])) : A(C) && A(h).length === 0 ? (E(), v(w, {
						key: 2,
						class: "h-48"
					})) : A(h).length === 0 ? (E(), v(T, {
						key: 3,
						icon: "i-lucide-bookmark",
						title: A(u)("dromedary.charts.empty"),
						description: A(u)("dromedary.charts.empty_description"),
						"data-testid": "dromedary-charts-empty"
					}, null, 8, ["title", "description"])) : (E(), b("div", L, [(E(!0), b(_, null, O(A(h), (t) => (E(), v(e, {
						key: t.id,
						chart: t
					}, {
						actions: j(() => [S(F, {
							chart: t,
							onChanged: P
						}, null, 8, ["chart"]), S(n, {
							chart: t,
							onChanged: M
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
export { R as default };
