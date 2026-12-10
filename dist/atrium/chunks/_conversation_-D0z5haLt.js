import { t as e } from "./DromedaryChart-ChV5Qf1r.js";
import { i as t, r as n } from "./api-oi5exfVh.js";
import { t as r } from "./DromedaryAsk-D1jp-Rma.js";
import { AtriumIntegrationScreen as i, AtriumNoAccess as a, AtriumSelect as o, atriumStatus as s, integrationData as c, navigateTo as l, useAtriumIntegration as u, useHead as d } from "@refactor-circus/atrium";
import { UAlert as f, UBadge as p, UButton as m, UCard as h, UCollapsible as g, UDashboardNavbar as _, UDashboardPanel as v, USkeleton as y } from "@refactor-circus/atrium/ui";
import { Fragment as b, computed as x, createBlock as S, createCommentVNode as C, createElementBlock as w, createElementVNode as T, createTextVNode as E, createVNode as D, defineComponent as O, isRef as k, onBeforeUnmount as A, onMounted as j, openBlock as M, ref as N, renderList as P, shallowRef as F, toDisplayString as I, unref as L, watch as R, withCtx as z } from "vue";
import { useI18n as B } from "vue-i18n";
import { useRoute as V } from "vue-router";
// src/components/DromedaryPin.vue?vue&type=script&setup=true&lang.ts
var H = ["data-testid"], U = {
	key: 2,
	class: "text-sm text-muted",
	"data-testid": "dromedary-pin-none"
}, W = /* @__PURE__ */ O({
	__name: "DromedaryPin",
	props: { chart: {} },
	setup(e) {
		let t = e, { t: n } = B(), { client: r } = u("dromedary"), i = F([]), a = N(""), s = N(!1), l = N(!1), d = N(!1), f = x(() => i.value.map((e) => ({
			value: e.id,
			label: e.name
		})));
		j(async () => {
			try {
				i.value = r ? c(await r.GET("/dashboards", { params: { query: { source: t.chart.source } } })).data : [];
			} catch {}
		});
		async function h() {
			if (r && a.value !== "") {
				d.value = !0, l.value = !1;
				try {
					c(await r.POST("/dashboards/{dashboard}/charts", {
						params: { path: { dashboard: a.value } },
						body: { chart: t.chart.id }
					})), s.value = !0;
				} catch {
					l.value = !0;
				} finally {
					d.value = !1;
				}
			}
		}
		return (t, r) => {
			let i = p, c = o, u = m;
			return M(), w("div", {
				class: "flex flex-wrap items-center gap-2",
				"data-testid": `dromedary-pin-${e.chart.id}`
			}, [L(s) ? (M(), S(i, {
				key: 0,
				color: "success",
				variant: "subtle",
				label: L(n)("dromedary.chart.pinned"),
				"data-testid": "dromedary-pin-done"
			}, null, 8, ["label"])) : L(l) ? (M(), S(i, {
				key: 1,
				color: "error",
				variant: "subtle",
				label: L(n)("dromedary.answer.action_failed"),
				"data-testid": "dromedary-pin-failed"
			}, null, 8, ["label"])) : C("", !0), L(f).length === 0 ? (M(), w("span", U, I(L(n)("dromedary.chart.no_dashboards")), 1)) : (M(), w(b, { key: 3 }, [D(c, {
				modelValue: L(a),
				"onUpdate:modelValue": r[0] ||= (e) => k(a) ? a.value = e : null,
				items: L(f),
				blank: L(n)("dromedary.chart.pin_to"),
				class: "w-48",
				"data-testid": "dromedary-pin-dashboard"
			}, null, 8, [
				"modelValue",
				"items",
				"blank"
			]), D(u, {
				size: "sm",
				color: "neutral",
				variant: "subtle",
				icon: "i-lucide-pin",
				loading: L(d),
				disabled: L(a) === "",
				"data-testid": "dromedary-pin-submit",
				onClick: h
			}, {
				default: z(() => [E(I(L(n)("dromedary.chart.pin")), 1)]),
				_: 1
			}, 8, ["loading", "disabled"])], 64))], 8, H);
		};
	}
}), G = { class: "flex min-w-0 flex-wrap items-center justify-between gap-2" }, K = { class: "flex items-center gap-2" }, q = { class: "flex items-center gap-2" }, J = {
	key: 2,
	class: "text-sm text-muted",
	"data-testid": "dromedary-answer-working"
}, Y = {
	key: 3,
	class: "whitespace-pre-wrap",
	"data-testid": "dromedary-answer-content"
}, X = {
	key: 4,
	class: "mt-4 grid gap-4",
	"data-testid": "dromedary-answer-charts"
}, Z = { class: "mt-2 space-y-3" }, Q = ["data-testid"], $ = { class: "flex flex-wrap items-center gap-2 text-sm" }, ee = {
	key: 0,
	class: "text-muted tabular-nums"
}, te = {
	key: 1,
	class: "text-muted tabular-nums"
}, ne = {
	key: 0,
	class: "mt-2 overflow-x-auto text-xs",
	"data-testid": "dromedary-step-input"
}, re = {
	key: 1,
	class: "mt-2 text-sm text-error",
	"data-testid": "dromedary-step-error"
}, ie = {
	key: 6,
	class: "mt-3 text-xs text-muted tabular-nums",
	"data-testid": "dromedary-answer-usage"
}, ae = /* @__PURE__ */ O({
	__name: "DromedaryAnswer",
	props: {
		answer: {},
		pollMs: { default: 1500 }
	},
	setup(r) {
		let i = r, { t: a } = B(), { client: o } = u("dromedary"), s = F(i.answer), l = N(!1), d = N(!1), _ = null, v = x(() => n(s.value.status)), y = x(() => s.value.steps ?? []), O = x(() => s.value.charts ?? []), k = x(() => s.value.usage);
		async function V() {
			if (o) {
				try {
					s.value = c(await o.GET("/answers/{answer}", { params: { path: { answer: s.value.id } } })).data;
				} catch {}
				H();
			}
		}
		function H() {
			_ !== null && (clearTimeout(_), _ = null), v.value || (_ = setTimeout(() => void V(), i.pollMs));
		}
		async function U(e) {
			if (o) {
				d.value = !0, l.value = !1;
				try {
					let t = { answer: s.value.id };
					c(e === "cancel" ? await o.POST("/answers/{answer}/cancel", { params: { path: t } }) : await o.POST("/answers/{answer}/verify", { params: { path: t } })), await V();
				} catch {
					l.value = !0;
				} finally {
					d.value = !1;
				}
			}
		}
		return R(() => i.answer, (e) => {
			s.value = e, H();
		}), j(H), A(() => {
			_ !== null && clearTimeout(_);
		}), (n, r) => {
			let i = p, o = m, c = f, u = g, _ = h;
			return M(), S(_, {
				"data-testid": `dromedary-answer-${L(s).id}`,
				"data-status": L(s).status
			}, {
				header: z(() => [T("div", G, [T("div", K, [D(i, {
					color: L(t)(L(s).status),
					variant: "subtle",
					label: L(a)(`dromedary.answer.status.${L(s).status ?? "pending"}`),
					"data-testid": "dromedary-answer-status"
				}, null, 8, ["color", "label"]), L(s).verified ? (M(), S(i, {
					key: 0,
					color: "success",
					variant: "subtle",
					icon: "i-lucide-badge-check",
					label: L(a)("dromedary.answer.verified"),
					"data-testid": "dromedary-answer-verified"
				}, null, 8, ["label"])) : C("", !0)]), T("div", q, [L(v) ? C("", !0) : (M(), S(o, {
					key: 0,
					size: "sm",
					color: "neutral",
					variant: "ghost",
					icon: "i-lucide-square",
					loading: L(d),
					"data-testid": "dromedary-answer-cancel",
					onClick: r[0] ||= (e) => U("cancel")
				}, {
					default: z(() => [E(I(L(a)("dromedary.answer.cancel")), 1)]),
					_: 1
				}, 8, ["loading"])), L(s).status === "answered" && !L(s).verified ? (M(), S(o, {
					key: 1,
					size: "sm",
					color: "neutral",
					variant: "subtle",
					icon: "i-lucide-check",
					loading: L(d),
					"data-testid": "dromedary-answer-verify",
					onClick: r[1] ||= (e) => U("verify")
				}, {
					default: z(() => [E(I(L(a)("dromedary.answer.verify")), 1)]),
					_: 1
				}, 8, ["loading"])) : C("", !0)])])]),
				default: z(() => [
					L(l) ? (M(), S(c, {
						key: 0,
						color: "error",
						variant: "subtle",
						title: L(a)("dromedary.answer.action_failed"),
						class: "mb-3",
						"data-testid": "dromedary-answer-action-failed"
					}, null, 8, ["title"])) : C("", !0),
					L(s).failure ? (M(), S(c, {
						key: 1,
						color: "error",
						variant: "subtle",
						title: L(s).failure,
						class: "mb-3",
						"data-testid": "dromedary-answer-failure"
					}, null, 8, ["title"])) : C("", !0),
					L(v) ? C("", !0) : (M(), w("p", J, I(L(a)("dromedary.answer.working")), 1)),
					L(s).content ? (M(), w("p", Y, I(L(s).content), 1)) : C("", !0),
					L(O).length > 0 ? (M(), w("div", X, [(M(!0), w(b, null, P(L(O), (t) => (M(), S(e, {
						key: t.id,
						chart: t
					}, {
						actions: z(() => [D(W, { chart: t }, null, 8, ["chart"])]),
						_: 2
					}, 1032, ["chart"]))), 128))])) : C("", !0),
					L(y).length > 0 ? (M(), S(u, {
						key: 5,
						class: "mt-4",
						"data-testid": "dromedary-answer-steps"
					}, {
						content: z(() => [T("div", Z, [(M(!0), w(b, null, P(L(y), (e) => (M(), w("div", {
							key: e.position,
							class: "rounded-md border border-default p-3",
							"data-testid": `dromedary-step-${e.position}`
						}, [
							T("div", $, [
								D(i, {
									color: "neutral",
									variant: "subtle",
									size: "sm",
									label: e.tool
								}, null, 8, ["label"]),
								e.row_count === null ? C("", !0) : (M(), w("span", ee, I(L(a)("dromedary.answer.rows", { count: e.row_count })), 1)),
								e.duration_ms === null ? C("", !0) : (M(), w("span", te, I(e.duration_ms) + " ms", 1))
							]),
							e.input ? (M(), w("pre", ne, I(e.input), 1)) : C("", !0),
							e.error ? (M(), w("p", re, I(e.error), 1)) : C("", !0)
						], 8, Q))), 128))])]),
						default: z(() => [D(o, {
							color: "neutral",
							variant: "ghost",
							size: "sm",
							icon: "i-lucide-list-tree",
							"trailing-icon": "i-lucide-chevron-down",
							"data-testid": "dromedary-answer-steps-toggle"
						}, {
							default: z(() => [E(I(L(a)("dromedary.answer.steps", { count: L(y).length })), 1)]),
							_: 1
						})]),
						_: 1
					})) : C("", !0),
					L(v) && L(k)?.input_tokens !== void 0 ? (M(), w("p", ie, I(L(a)("dromedary.answer.tokens", {
						input: L(k).input_tokens,
						output: L(k).output_tokens ?? 0
					})), 1)) : C("", !0)
				]),
				_: 1
			}, 8, ["data-testid", "data-status"]);
		};
	}
}), oe = {
	key: 4,
	class: "space-y-4",
	"data-testid": "dromedary-conversation"
}, se = ["data-testid"], ce = { class: "max-w-prose whitespace-pre-wrap rounded-lg bg-elevated px-4 py-2" }, le = /* @__PURE__ */ O({
	__name: "[conversation]",
	setup(e) {
		let t = V(), { t: n } = B(), { client: o } = u("dromedary"), p = x(() => String(t.params.conversation)), h = F(null), g = F(null), O = N(!0), k = N(!1), A = x(() => s(g.value)), j = x(() => h.value?.title ?? n("dromedary.conversation.title"));
		async function H() {
			if (o) {
				O.value = !0, g.value = null;
				try {
					h.value = c(await o.GET("/conversations/{conversation}", { params: { path: { conversation: p.value } } })).data;
				} catch (e) {
					h.value = null, g.value = e;
				} finally {
					O.value = !1;
				}
			}
		}
		async function U() {
			if (o) {
				k.value = !1;
				try {
					c(await o.DELETE("/conversations/{conversation}", { params: { path: { conversation: p.value } } })), await l("/dromedary/conversations");
				} catch {
					k.value = !0;
				}
			}
		}
		return R(p, () => void H(), { immediate: !0 }), d({ title: () => j.value }), (e, t) => {
			let o = m, s = _, c = a, l = f, u = y, d = i, x = v;
			return M(), S(x, null, {
				header: z(() => [D(s, { title: L(j) }, {
					leading: z(() => [D(o, {
						to: "/dromedary/conversations",
						icon: "i-lucide-arrow-left",
						color: "neutral",
						variant: "ghost",
						"aria-label": L(n)("dromedary.back")
					}, null, 8, ["aria-label"])]),
					right: z(() => [L(h) ? (M(), S(o, {
						key: 0,
						icon: "i-lucide-trash-2",
						color: "neutral",
						variant: "ghost",
						"data-testid": "dromedary-conversation-delete",
						onClick: U
					}, {
						default: z(() => [E(I(L(n)("dromedary.conversation.delete")), 1)]),
						_: 1
					})) : C("", !0)]),
					_: 1
				}, 8, ["title"])]),
				body: z(() => [D(d, {
					"screen-key": "dromedary.conversation",
					record: L(p)
				}, {
					default: z(() => [L(A) === 403 ? (M(), S(c, { key: 0 })) : L(A) === 404 ? (M(), S(l, {
						key: 1,
						color: "neutral",
						variant: "subtle",
						icon: "i-lucide-search-x",
						title: L(n)("dromedary.conversation.not_found"),
						description: L(n)("dromedary.conversation.not_found_description"),
						"data-testid": "dromedary-conversation-not-found"
					}, null, 8, ["title", "description"])) : L(g) ? (M(), S(l, {
						key: 2,
						color: "error",
						title: L(n)("dromedary.conversation.load_failed"),
						"data-testid": "dromedary-conversation-failed"
					}, null, 8, ["title"])) : L(O) && !L(h) ? (M(), S(u, {
						key: 3,
						class: "h-40"
					})) : L(h) ? (M(), w("div", oe, [
						L(k) ? (M(), S(l, {
							key: 0,
							color: "error",
							variant: "subtle",
							title: L(n)("dromedary.conversation.delete_failed"),
							"data-testid": "dromedary-conversation-delete-failed"
						}, null, 8, ["title"])) : C("", !0),
						(M(!0), w(b, null, P(L(h).messages ?? [], (e) => (M(), w(b, { key: e.id }, [e.role === "user" ? (M(), w("div", {
							key: 0,
							class: "flex justify-end",
							"data-testid": `dromedary-question-${e.id}`
						}, [T("p", ce, I(e.content), 1)], 8, se)) : (M(), S(ae, {
							key: 1,
							answer: e
						}, null, 8, ["answer"]))], 64))), 128)),
						D(r, {
							source: L(h).source,
							conversation: L(h).id,
							onAsked: H
						}, null, 8, ["source", "conversation"])
					])) : C("", !0)]),
					_: 1
				}, 8, ["record"])]),
				_: 1
			});
		};
	}
});
export { le as default };
