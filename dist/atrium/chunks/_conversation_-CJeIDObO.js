import { t as e } from "./DromedaryChart-BC3JJsF-.js";
import { t } from "./DromedarySave-Clscp5Go.js";
import { c as n, o as r, s as i } from "./api-9hThodI7.js";
import { t as a } from "./DromedaryAsk-C08rCNvD.js";
import { AtriumIntegrationScreen as o, AtriumNoAccess as s, atriumStatus as c, integrationData as l, navigateTo as u, useAtriumIntegration as d, useHead as f } from "@refactor-circus/atrium";
import { UAlert as p, UBadge as m, UButton as h, UCard as g, UCollapsible as _, UDashboardNavbar as v, UDashboardPanel as y, USkeleton as b } from "@refactor-circus/atrium/ui";
import { Fragment as x, computed as S, createBlock as C, createCommentVNode as w, createElementBlock as T, createElementVNode as E, createTextVNode as D, createVNode as O, defineComponent as k, onBeforeUnmount as A, onMounted as j, openBlock as M, ref as N, renderList as P, shallowRef as F, toDisplayString as I, unref as L, watch as R, withCtx as z } from "vue";
import { useI18n as B } from "vue-i18n";
import { useRoute as V } from "vue-router";
// src/components/DromedaryAnswer.vue?vue&type=script&setup=true&lang.ts
var H = { class: "flex min-w-0 flex-wrap items-center justify-between gap-2" }, U = { class: "flex items-center gap-2" }, W = { class: "flex items-center gap-2" }, G = {
	key: 2,
	class: "text-sm text-muted",
	"data-testid": "dromedary-answer-working"
}, K = {
	key: 3,
	class: "whitespace-pre-wrap",
	"data-testid": "dromedary-answer-content"
}, q = {
	key: 4,
	class: "mt-4 grid gap-4",
	"data-testid": "dromedary-answer-charts"
}, J = { class: "mt-2 space-y-3" }, ee = ["data-testid"], te = { class: "flex flex-wrap items-center gap-2 text-sm" }, ne = {
	key: 0,
	class: "text-muted tabular-nums"
}, re = {
	key: 1,
	class: "text-muted tabular-nums"
}, ie = {
	key: 0,
	class: "mt-2 overflow-x-auto text-xs",
	"data-testid": "dromedary-step-input"
}, ae = {
	key: 1,
	class: "mt-2 text-sm text-error",
	"data-testid": "dromedary-step-error"
}, oe = {
	key: 6,
	class: "mt-3 text-xs text-muted tabular-nums",
	"data-testid": "dromedary-answer-usage"
}, Y = /* @__PURE__ */ k({
	__name: "DromedaryAnswer",
	props: {
		answer: {},
		pollMs: { default: 1500 }
	},
	setup(a) {
		let o = a, { t: s } = B(), { client: c } = d("dromedary"), u = F(o.answer), f = N(!1), v = N(!1), y = null, b = S(() => r(u.value.status)), k = S(() => u.value.steps ?? []), V = S(() => u.value.charts ?? []), Y = S(() => u.value.status === "answered" && k.value.some((e) => e.tool === "run-query" && e.error === null) && !V.value.some(i)), X = S(() => u.value.usage);
		async function Z() {
			if (c) {
				try {
					u.value = l(await c.GET("/answers/{answer}", { params: { path: { answer: u.value.id } } })).data;
				} catch {}
				Q();
			}
		}
		function Q() {
			y !== null && (clearTimeout(y), y = null), b.value || (y = setTimeout(() => void Z(), o.pollMs));
		}
		async function $(e) {
			if (c) {
				v.value = !0, f.value = !1;
				try {
					let t = { answer: u.value.id };
					l(e === "cancel" ? await c.POST("/answers/{answer}/cancel", { params: { path: t } }) : await c.POST("/answers/{answer}/verify", { params: { path: t } })), await Z();
				} catch {
					f.value = !0;
				} finally {
					v.value = !1;
				}
			}
		}
		R(() => o.answer, (e) => {
			u.value = e, Q();
		});
		async function se() {
			if (c) {
				v.value = !0, f.value = !1;
				try {
					let e = l(await c.POST("/answers/{answer}/result", { params: { path: { answer: u.value.id } } })).data;
					u.value = {
						...u.value,
						charts: [...V.value, e]
					};
				} catch {
					f.value = !0;
				} finally {
					v.value = !1;
				}
			}
		}
		return j(Q), A(() => {
			y !== null && clearTimeout(y);
		}), (r, i) => {
			let a = m, o = h, c = p, l = _, d = g;
			return M(), C(d, {
				"data-testid": `dromedary-answer-${L(u).id}`,
				"data-status": L(u).status
			}, {
				header: z(() => [E("div", H, [E("div", U, [O(a, {
					color: L(n)(L(u).status),
					variant: "subtle",
					label: L(s)(`dromedary.answer.status.${L(u).status ?? "pending"}`),
					"data-testid": "dromedary-answer-status"
				}, null, 8, ["color", "label"]), L(u).verified ? (M(), C(a, {
					key: 0,
					color: "success",
					variant: "subtle",
					icon: "i-lucide-badge-check",
					label: L(s)("dromedary.answer.verified"),
					"data-testid": "dromedary-answer-verified"
				}, null, 8, ["label"])) : w("", !0)]), E("div", W, [
					L(b) ? w("", !0) : (M(), C(o, {
						key: 0,
						size: "sm",
						color: "neutral",
						variant: "ghost",
						icon: "i-lucide-square",
						loading: L(v),
						"data-testid": "dromedary-answer-cancel",
						onClick: i[0] ||= (e) => $("cancel")
					}, {
						default: z(() => [D(I(L(s)("dromedary.answer.cancel")), 1)]),
						_: 1
					}, 8, ["loading"])),
					L(Y) ? (M(), C(o, {
						key: 1,
						size: "sm",
						color: "neutral",
						variant: "subtle",
						icon: "i-lucide-table",
						loading: L(v),
						"data-testid": "dromedary-answer-save-result",
						onClick: se
					}, {
						default: z(() => [D(I(L(s)("dromedary.answer.save_result")), 1)]),
						_: 1
					}, 8, ["loading"])) : w("", !0),
					L(u).status === "answered" && !L(u).verified ? (M(), C(o, {
						key: 2,
						size: "sm",
						color: "neutral",
						variant: "subtle",
						icon: "i-lucide-check",
						loading: L(v),
						"data-testid": "dromedary-answer-verify",
						onClick: i[1] ||= (e) => $("verify")
					}, {
						default: z(() => [D(I(L(s)("dromedary.answer.verify")), 1)]),
						_: 1
					}, 8, ["loading"])) : w("", !0)
				])])]),
				default: z(() => [
					L(f) ? (M(), C(c, {
						key: 0,
						color: "error",
						variant: "subtle",
						title: L(s)("dromedary.answer.action_failed"),
						class: "mb-3",
						"data-testid": "dromedary-answer-action-failed"
					}, null, 8, ["title"])) : w("", !0),
					L(u).failure ? (M(), C(c, {
						key: 1,
						color: "error",
						variant: "subtle",
						title: L(u).failure,
						class: "mb-3",
						"data-testid": "dromedary-answer-failure"
					}, null, 8, ["title"])) : w("", !0),
					L(b) ? w("", !0) : (M(), T("p", G, I(L(s)("dromedary.answer.working")), 1)),
					L(u).content ? (M(), T("p", K, I(L(u).content), 1)) : w("", !0),
					L(V).length > 0 ? (M(), T("div", q, [(M(!0), T(x, null, P(L(V), (n) => (M(), C(e, {
						key: n.id,
						chart: n
					}, {
						actions: z(() => [O(t, { chart: n }, null, 8, ["chart"])]),
						_: 2
					}, 1032, ["chart"]))), 128))])) : w("", !0),
					L(k).length > 0 ? (M(), C(l, {
						key: 5,
						class: "mt-4",
						"data-testid": "dromedary-answer-steps"
					}, {
						content: z(() => [E("div", J, [(M(!0), T(x, null, P(L(k), (e) => (M(), T("div", {
							key: e.position,
							class: "rounded-md border border-default p-3",
							"data-testid": `dromedary-step-${e.position}`
						}, [
							E("div", te, [
								O(a, {
									color: "neutral",
									variant: "subtle",
									size: "sm",
									label: e.tool
								}, null, 8, ["label"]),
								e.row_count === null ? w("", !0) : (M(), T("span", ne, I(L(s)("dromedary.answer.rows", { count: e.row_count })), 1)),
								e.duration_ms === null ? w("", !0) : (M(), T("span", re, I(e.duration_ms) + " ms", 1))
							]),
							e.input ? (M(), T("pre", ie, I(e.input), 1)) : w("", !0),
							e.error ? (M(), T("p", ae, I(e.error), 1)) : w("", !0)
						], 8, ee))), 128))])]),
						default: z(() => [O(o, {
							color: "neutral",
							variant: "ghost",
							size: "sm",
							icon: "i-lucide-list-tree",
							"trailing-icon": "i-lucide-chevron-down",
							"data-testid": "dromedary-answer-steps-toggle"
						}, {
							default: z(() => [D(I(L(s)("dromedary.answer.steps", { count: L(k).length })), 1)]),
							_: 1
						})]),
						_: 1
					})) : w("", !0),
					L(b) && L(X)?.input_tokens !== void 0 ? (M(), T("p", oe, I(L(s)("dromedary.answer.tokens", {
						input: L(X).input_tokens,
						output: L(X).output_tokens ?? 0
					})), 1)) : w("", !0)
				]),
				_: 1
			}, 8, ["data-testid", "data-status"]);
		};
	}
}), X = {
	key: 4,
	class: "space-y-4",
	"data-testid": "dromedary-conversation"
}, Z = ["data-testid"], Q = { class: "max-w-prose whitespace-pre-wrap rounded-lg bg-elevated px-4 py-2" }, $ = /* @__PURE__ */ k({
	__name: "[conversation]",
	setup(e) {
		let t = V(), { t: n } = B(), { client: r } = d("dromedary"), i = S(() => String(t.params.conversation)), m = F(null), g = F(null), _ = N(!0), k = N(!1), A = S(() => c(g.value)), j = S(() => m.value?.title ?? n("dromedary.conversation.title"));
		async function H() {
			if (r) {
				_.value = !0, g.value = null;
				try {
					m.value = l(await r.GET("/conversations/{conversation}", { params: { path: { conversation: i.value } } })).data;
				} catch (e) {
					m.value = null, g.value = e;
				} finally {
					_.value = !1;
				}
			}
		}
		async function U() {
			if (r) {
				k.value = !1;
				try {
					l(await r.DELETE("/conversations/{conversation}", { params: { path: { conversation: i.value } } })), await u("/dromedary/conversations");
				} catch {
					k.value = !0;
				}
			}
		}
		return R(i, () => void H(), { immediate: !0 }), f({ title: () => j.value }), (e, t) => {
			let r = h, c = v, l = s, u = p, d = b, f = o, S = y;
			return M(), C(S, null, {
				header: z(() => [O(c, { title: L(j) }, {
					leading: z(() => [O(r, {
						to: "/dromedary/conversations",
						icon: "i-lucide-arrow-left",
						color: "neutral",
						variant: "ghost",
						"aria-label": L(n)("dromedary.back")
					}, null, 8, ["aria-label"])]),
					right: z(() => [L(m) ? (M(), C(r, {
						key: 0,
						icon: "i-lucide-trash-2",
						color: "neutral",
						variant: "ghost",
						"data-testid": "dromedary-conversation-delete",
						onClick: U
					}, {
						default: z(() => [D(I(L(n)("dromedary.conversation.delete")), 1)]),
						_: 1
					})) : w("", !0)]),
					_: 1
				}, 8, ["title"])]),
				body: z(() => [O(f, {
					"screen-key": "dromedary.conversation",
					record: L(i)
				}, {
					default: z(() => [L(A) === 403 ? (M(), C(l, { key: 0 })) : L(A) === 404 ? (M(), C(u, {
						key: 1,
						color: "neutral",
						variant: "subtle",
						icon: "i-lucide-search-x",
						title: L(n)("dromedary.conversation.not_found"),
						description: L(n)("dromedary.conversation.not_found_description"),
						"data-testid": "dromedary-conversation-not-found"
					}, null, 8, ["title", "description"])) : L(g) ? (M(), C(u, {
						key: 2,
						color: "error",
						title: L(n)("dromedary.conversation.load_failed"),
						"data-testid": "dromedary-conversation-failed"
					}, null, 8, ["title"])) : L(_) && !L(m) ? (M(), C(d, {
						key: 3,
						class: "h-40"
					})) : L(m) ? (M(), T("div", X, [
						L(k) ? (M(), C(u, {
							key: 0,
							color: "error",
							variant: "subtle",
							title: L(n)("dromedary.conversation.delete_failed"),
							"data-testid": "dromedary-conversation-delete-failed"
						}, null, 8, ["title"])) : w("", !0),
						(M(!0), T(x, null, P(L(m).messages ?? [], (e) => (M(), T(x, { key: e.id }, [e.role === "user" ? (M(), T("div", {
							key: 0,
							class: "flex justify-end",
							"data-testid": `dromedary-question-${e.id}`
						}, [E("p", Q, I(e.content), 1)], 8, Z)) : (M(), C(Y, {
							key: 1,
							answer: e
						}, null, 8, ["answer"]))], 64))), 128)),
						O(a, {
							source: L(m).source,
							conversation: L(m).id,
							onAsked: H
						}, null, 8, ["source", "conversation"])
					])) : w("", !0)]),
					_: 1
				}, 8, ["record"])]),
				_: 1
			});
		};
	}
});
export { $ as default };
