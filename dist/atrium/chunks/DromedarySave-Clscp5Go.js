import { t as e } from "./api-9hThodI7.js";
import { AtriumSelect as t, atriumLayout as n, atriumOrdered as r, integrationData as i, useAtriumApi as a, useAtriumIntegration as o } from "@refactor-circus/atrium";
import { UAlert as s, UBadge as c, UButton as l, UFormField as u, UInput as d, UModal as f } from "@refactor-circus/atrium/ui";
import { computed as p, createBlock as m, createCommentVNode as h, createElementBlock as g, createElementVNode as _, createTextVNode as v, createVNode as y, defineComponent as b, isRef as x, mergeModels as S, openBlock as C, ref as w, shallowRef as T, toDisplayString as E, unref as D, useModel as O, watch as k, withCtx as A } from "vue";
import { useI18n as j } from "vue-i18n";
// src/components/DromedaryAddToDashboard.vue?vue&type=script&setup=true&lang.ts
var M = {
	class: "space-y-3",
	"data-testid": "dromedary-add"
}, N = { class: "text-sm text-muted" }, P = "new", F = /* @__PURE__ */ b({
	__name: "DromedaryAddToDashboard",
	props: /*@__PURE__*/ S({ chart: {} }, {
		open: {
			type: Boolean,
			default: !1
		},
		openModifiers: {}
	}),
	emits: /*@__PURE__*/ S(["saved"], ["update:open"]),
	setup(c, { emit: g }) {
		let b = c, S = g, F = O(c, "open"), { t: I } = j(), { client: L } = o("dromedary"), R = a(), z = T([]), B = w(""), V = w(""), H = w(!1), U = w(!1), W = w(!1), G = p(() => [...z.value.map((e) => ({
			value: e.uuid,
			label: e.name
		})), {
			value: P,
			label: I("dromedary.add.new")
		}]), K = p(() => B.value !== "" && (B.value !== P || V.value.trim() !== ""));
		k(F, async (e) => {
			if (e) {
				U.value = !1, W.value = !1;
				try {
					z.value = (await R("/dashboards")).data.filter((e) => e.permission !== "view");
				} catch {
					z.value = [];
				}
				B.value = z.value[0]?.uuid ?? P;
			}
		});
		async function q() {
			if (L && K.value) {
				H.value = !0, U.value = !1;
				try {
					b.chart.saved || S("saved", i(await L.POST("/charts/{chart}/save", { params: { path: { chart: b.chart.id } } })).data);
					let t = B.value === P ? (await R("/dashboards", {
						method: "POST",
						body: { name: V.value.trim() }
					})).data.uuid : B.value, a = (await R(`/dashboards/${encodeURIComponent(t)}`)).data;
					if (!a) throw Error("The dashboard is gone.");
					await R(`/dashboards/${encodeURIComponent(t)}/layout`, {
						method: "PUT",
						body: {
							version: a.version,
							widgets: n([...r(a.widgets ?? []).map((e) => ({
								uuid: e.uuid,
								key: e.key,
								grid: e.grid,
								settings: e.settings ?? {}
							})), {
								key: e.key,
								grid: {
									row: null,
									column: null,
									width: e.width,
									height: e.height
								},
								settings: { chart: b.chart.id }
							}])
						}
					}), W.value = !0, V.value = "";
				} catch {
					U.value = !0;
				} finally {
					H.value = !1;
				}
			}
		}
		return (e, n) => {
			let r = s, i = t, a = u, o = d, p = l, g = f;
			return C(), m(g, {
				open: F.value,
				"onUpdate:open": n[2] ||= (e) => F.value = e,
				title: D(I)("dromedary.add.title"),
				description: c.chart.title
			}, {
				body: A(() => [_("div", M, [
					D(W) ? (C(), m(r, {
						key: 0,
						color: "success",
						variant: "subtle",
						title: D(I)("dromedary.add.done"),
						"data-testid": "dromedary-add-done"
					}, null, 8, ["title"])) : D(U) ? (C(), m(r, {
						key: 1,
						color: "error",
						variant: "subtle",
						title: D(I)("dromedary.add.failed"),
						"data-testid": "dromedary-add-failed"
					}, null, 8, ["title"])) : h("", !0),
					y(a, {
						label: D(I)("dromedary.add.dashboard"),
						name: "dashboard"
					}, {
						default: A(() => [y(i, {
							modelValue: D(B),
							"onUpdate:modelValue": n[0] ||= (e) => x(B) ? B.value = e : null,
							items: D(G),
							class: "w-full",
							"data-testid": "dromedary-add-dashboard"
						}, null, 8, ["modelValue", "items"])]),
						_: 1
					}, 8, ["label"]),
					D(B) === P ? (C(), m(a, {
						key: 2,
						label: D(I)("dromedary.add.name"),
						name: "name"
					}, {
						default: A(() => [y(o, {
							modelValue: D(V),
							"onUpdate:modelValue": n[1] ||= (e) => x(V) ? V.value = e : null,
							class: "w-full",
							"data-testid": "dromedary-add-name"
						}, null, 8, ["modelValue"])]),
						_: 1
					}, 8, ["label"])) : h("", !0),
					_("p", N, E(D(I)("dromedary.add.hint")), 1)
				])]),
				footer: A(() => [y(p, {
					icon: "i-lucide-layout-dashboard",
					loading: D(H),
					disabled: !D(K),
					"data-testid": "dromedary-add-submit",
					onClick: q
				}, {
					default: A(() => [v(E(D(I)("dromedary.add.submit")), 1)]),
					_: 1
				}, 8, ["loading", "disabled"])]),
				_: 1
			}, 8, [
				"open",
				"title",
				"description"
			]);
		};
	}
}), I = ["data-testid"], L = /* @__PURE__ */ b({
	__name: "DromedarySave",
	props: { chart: {} },
	emits: ["changed"],
	setup(e, { emit: t }) {
		let n = e, r = t, { t: a } = j(), { client: s } = o("dromedary"), u = T(n.chart), d = w(!1), f = w(!1), p = w(!1);
		k(() => n.chart, (e) => {
			u.value = e;
		});
		function _(e) {
			u.value = {
				...u.value,
				saved: e.saved,
				saved_at: e.saved_at
			}, r("changed", u.value);
		}
		async function b() {
			if (s) {
				f.value = !0, p.value = !1;
				try {
					let e = { path: { chart: u.value.id } };
					_(i(u.value.saved ? await s.DELETE("/charts/{chart}/save", { params: e }) : await s.POST("/charts/{chart}/save", { params: e })).data);
				} catch {
					p.value = !0;
				} finally {
					f.value = !1;
				}
			}
		}
		return (t, n) => {
			let r = c, i = l;
			return C(), g("div", {
				class: "flex flex-wrap items-center gap-2",
				"data-testid": `dromedary-save-${e.chart.id}`
			}, [
				D(p) ? (C(), m(r, {
					key: 0,
					color: "error",
					variant: "subtle",
					label: D(a)("dromedary.answer.action_failed"),
					"data-testid": "dromedary-save-failed"
				}, null, 8, ["label"])) : h("", !0),
				y(i, {
					size: "sm",
					color: "neutral",
					variant: D(u).saved ? "solid" : "subtle",
					icon: D(u).saved ? "i-lucide-bookmark-check" : "i-lucide-bookmark",
					loading: D(f),
					"data-testid": "dromedary-save-toggle",
					onClick: b
				}, {
					default: A(() => [v(E(D(u).saved ? D(a)("dromedary.chart.saved") : D(a)("dromedary.chart.save")), 1)]),
					_: 1
				}, 8, [
					"variant",
					"icon",
					"loading"
				]),
				y(i, {
					size: "sm",
					color: "neutral",
					variant: "subtle",
					icon: "i-lucide-layout-dashboard",
					"data-testid": "dromedary-save-add",
					onClick: n[0] ||= () => {
						d.value = !0;
					}
				}, {
					default: A(() => [v(E(D(a)("dromedary.chart.add")), 1)]),
					_: 1
				}),
				y(F, {
					open: D(d),
					"onUpdate:open": n[1] ||= (e) => x(d) ? d.value = e : null,
					chart: D(u),
					onSaved: _
				}, null, 8, ["open", "chart"])
			], 8, I);
		};
	}
});
export { L as t };
