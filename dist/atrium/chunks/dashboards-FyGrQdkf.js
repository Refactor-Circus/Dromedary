import { t as e } from "./api-oi5exfVh.js";
import { AtriumIntegrationScreen as t, AtriumNoAccess as n, AtriumSelect as r, atriumStatus as i, integrationData as a, useAtriumIntegration as o, useHead as s } from "@refactor-circus/atrium";
import { UAlert as c, UBadge as l, UButton as u, UCard as d, UDashboardNavbar as f, UDashboardPanel as ee, UEmpty as te, UForm as p, UFormField as m, UInput as h, USkeleton as g } from "@refactor-circus/atrium/ui";
import { Fragment as _, computed as v, createBlock as y, createCommentVNode as b, createElementBlock as x, createElementVNode as S, createTextVNode as C, createVNode as w, defineComponent as T, onMounted as E, openBlock as D, reactive as O, ref as k, renderList as A, shallowRef as j, toDisplayString as M, unref as N, withCtx as P } from "vue";
import { useI18n as F } from "vue-i18n";
// src/pages/dashboards/index.vue?vue&type=script&setup=true&lang.ts
var I = {
	class: "space-y-4",
	"data-testid": "dromedary-dashboards-page"
}, L = {
	key: 4,
	class: "space-y-2",
	"data-testid": "dromedary-dashboards"
}, R = { class: "flex flex-wrap items-center justify-between gap-3" }, z = { class: "font-medium" }, B = { class: "text-sm text-muted" }, V = { class: "ms-2 tabular-nums" }, H = /* @__PURE__ */ T({
	__name: "index",
	setup(T) {
		let { t: H } = F(), { client: U } = o("dromedary"), W = j([]), G = j([]), K = j(null), q = j(null), J = k(!0), Y = O({
			source: "",
			name: ""
		}), X = v(() => G.value.map((e) => ({
			value: e.key,
			label: e.label
		}))), Z = v(() => e(q.value)), Q = v(() => i(q.value) === 403), ne = v(() => q.value !== null && !Q.value && Object.keys(Z.value).length === 0);
		s({ title: () => H("dromedary.dashboards.title") });
		async function $() {
			if (U) {
				J.value = !0, K.value = null;
				try {
					W.value = a(await U.GET("/dashboards", { params: { query: { per_page: 100 } } })).data;
				} catch (e) {
					K.value = e;
				} finally {
					J.value = !1;
				}
			}
		}
		async function re() {
			if (U) {
				q.value = null;
				try {
					a(await U.POST("/dashboards", { body: {
						source: Y.source,
						name: Y.name
					} })), Y.name = "", await $();
				} catch (e) {
					q.value = e;
				}
			}
		}
		return E(async () => {
			await $();
			try {
				G.value = U ? a(await U.GET("/sources")).data : [], G.value.length === 1 && (Y.source = G.value[0].key);
			} catch {}
		}), (e, a) => {
			let o = f, s = n, v = c, T = g, E = te, O = l, k = u, j = d, F = r, U = m, G = h, q = p, $ = t, ie = ee;
			return D(), y(ie, null, {
				header: P(() => [w(o, { title: N(H)("dromedary.dashboards.title") }, null, 8, ["title"])]),
				body: P(() => [w($, { "screen-key": "dromedary.dashboards" }, {
					default: P(() => [S("div", I, [("atriumStatus" in e ? e.atriumStatus : N(i))(N(K)) === 403 ? (D(), y(s, { key: 0 })) : N(K) ? (D(), y(v, {
						key: 1,
						color: "error",
						title: N(H)("dromedary.dashboards.load_failed"),
						"data-testid": "dromedary-dashboards-failed"
					}, null, 8, ["title"])) : N(J) && N(W).length === 0 ? (D(), y(T, {
						key: 2,
						class: "h-24"
					})) : N(W).length === 0 ? (D(), y(E, {
						key: 3,
						icon: "i-lucide-layout-dashboard",
						title: N(H)("dromedary.dashboards.empty"),
						description: N(H)("dromedary.dashboards.empty_description"),
						"data-testid": "dromedary-dashboards-empty"
					}, null, 8, ["title", "description"])) : (D(), x("div", L, [(D(!0), x(_, null, A(N(W), (e) => (D(), y(j, {
						key: e.id,
						"data-testid": `dromedary-dashboard-${e.id}`
					}, {
						default: P(() => [S("div", R, [S("div", null, [S("p", z, M(e.name), 1), S("p", B, [w(O, {
							color: "neutral",
							variant: "subtle",
							size: "sm",
							label: e.source
						}, null, 8, ["label"]), S("span", V, M(N(H)("dromedary.dashboards.charts", { count: e.charts_count ?? 0 })), 1)])]), w(k, {
							to: `/dromedary/dashboards/${e.id}`,
							color: "neutral",
							variant: "subtle",
							"trailing-icon": "i-lucide-arrow-right",
							"data-testid": "dromedary-dashboard-open"
						}, {
							default: P(() => [C(M(N(H)("dromedary.dashboards.open")), 1)]),
							_: 1
						}, 8, ["to"])])]),
						_: 2
					}, 1032, ["data-testid"]))), 128))])), N(K) ? b("", !0) : (D(), y(j, {
						key: 5,
						"data-testid": "dromedary-dashboard-create"
					}, {
						default: P(() => [N(Q) ? (D(), y(s, {
							key: 0,
							compact: "",
							class: "mb-3"
						})) : N(ne) ? (D(), y(v, {
							key: 1,
							color: "error",
							variant: "subtle",
							title: N(H)("dromedary.dashboards.create_failed"),
							class: "mb-3",
							"data-testid": "dromedary-dashboard-create-failed"
						}, null, 8, ["title"])) : b("", !0), w(q, {
							state: N(Y),
							class: "flex flex-wrap items-start gap-3",
							"data-testid": "dromedary-dashboard-form",
							onSubmit: re
						}, {
							default: P(() => [
								w(U, {
									label: N(H)("dromedary.ask.source"),
									name: "source",
									error: N(Z).source?.[0],
									class: "w-56"
								}, {
									default: P(() => [w(F, {
										modelValue: N(Y).source,
										"onUpdate:modelValue": a[0] ||= (e) => N(Y).source = e,
										items: N(X),
										blank: N(H)("dromedary.ask.source_placeholder"),
										class: "w-full",
										"data-testid": "dromedary-dashboard-source"
									}, null, 8, [
										"modelValue",
										"items",
										"blank"
									])]),
									_: 1
								}, 8, ["label", "error"]),
								w(U, {
									label: N(H)("dromedary.dashboards.name"),
									name: "name",
									error: N(Z).name?.[0],
									class: "min-w-56 flex-1"
								}, {
									default: P(() => [w(G, {
										modelValue: N(Y).name,
										"onUpdate:modelValue": a[1] ||= (e) => N(Y).name = e,
										required: "",
										class: "w-full",
										"data-testid": "dromedary-dashboard-name"
									}, null, 8, ["modelValue"])]),
									_: 1
								}, 8, ["label", "error"]),
								w(k, {
									type: "submit",
									icon: "i-lucide-plus",
									class: "mt-field-label",
									disabled: N(Y).source === "",
									"data-testid": "dromedary-dashboard-submit"
								}, {
									default: P(() => [C(M(N(H)("dromedary.dashboards.create")), 1)]),
									_: 1
								}, 8, ["disabled"])
							]),
							_: 1
						}, 8, ["state"])]),
						_: 1
					}))])]),
					_: 1
				})]),
				_: 1
			});
		};
	}
});
export { H as default };
