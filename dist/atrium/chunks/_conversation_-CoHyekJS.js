import { t as e } from "./DromedaryChart-B0BSbDmN.js";
import { t } from "./DromedarySave-CUFGC3OW.js";
import { a as n, o as r } from "./api-CmknU2-9.js";
import { t as i } from "./DromedaryAsk-BXfO5g_r.js";
import { AtriumIntegrationScreen as a, AtriumNoAccess as o, atriumStatus as s, integrationData as c, navigateTo as l, useAtriumIntegration as u, useHead as d } from "@refactor-circus/atrium";
import { UAlert as f, UBadge as p, UButton as m, UCard as h, UCollapsible as g, UDashboardNavbar as _, UDashboardPanel as v, USkeleton as y } from "@refactor-circus/atrium/ui";
import { Fragment as b, computed as x, createBlock as S, createCommentVNode as C, createElementBlock as w, createElementVNode as T, createTextVNode as E, createVNode as D, defineComponent as O, onBeforeUnmount as k, onMounted as A, openBlock as j, ref as M, renderList as N, shallowRef as P, toDisplayString as F, unref as I, watch as L, withCtx as R } from "vue";
import { useI18n as z } from "vue-i18n";
import { useRoute as B } from "vue-router";
// src/components/DromedaryAnswer.vue?vue&type=script&setup=true&lang.ts
var V = { class: "flex min-w-0 flex-wrap items-center justify-between gap-2" }, H = { class: "flex items-center gap-2" }, U = { class: "flex items-center gap-2" }, W = {
	key: 2,
	class: "text-sm text-muted",
	"data-testid": "dromedary-answer-working"
}, G = {
	key: 3,
	class: "whitespace-pre-wrap",
	"data-testid": "dromedary-answer-content"
}, K = {
	key: 4,
	class: "mt-4 grid gap-4",
	"data-testid": "dromedary-answer-charts"
}, q = { class: "mt-2 space-y-3" }, J = ["data-testid"], Y = { class: "flex flex-wrap items-center gap-2 text-sm" }, ee = {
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
}, X = /* @__PURE__ */ O({
	__name: "DromedaryAnswer",
	props: {
		answer: {},
		pollMs: { default: 1500 }
	},
	setup(i) {
		let a = i, { t: o } = z(), { client: s } = u("dromedary"), l = P(a.answer), d = M(!1), _ = M(!1), v = null, y = x(() => n(l.value.status)), O = x(() => l.value.steps ?? []), B = x(() => l.value.charts ?? []), X = x(() => l.value.usage);
		async function Z() {
			if (s) {
				try {
					l.value = c(await s.GET("/answers/{answer}", { params: { path: { answer: l.value.id } } })).data;
				} catch {}
				Q();
			}
		}
		function Q() {
			v !== null && (clearTimeout(v), v = null), y.value || (v = setTimeout(() => void Z(), a.pollMs));
		}
		async function $(e) {
			if (s) {
				_.value = !0, d.value = !1;
				try {
					let t = { answer: l.value.id };
					c(e === "cancel" ? await s.POST("/answers/{answer}/cancel", { params: { path: t } }) : await s.POST("/answers/{answer}/verify", { params: { path: t } })), await Z();
				} catch {
					d.value = !0;
				} finally {
					_.value = !1;
				}
			}
		}
		return L(() => a.answer, (e) => {
			l.value = e, Q();
		}), A(Q), k(() => {
			v !== null && clearTimeout(v);
		}), (n, i) => {
			let a = p, s = m, c = f, u = g, v = h;
			return j(), S(v, {
				"data-testid": `dromedary-answer-${I(l).id}`,
				"data-status": I(l).status
			}, {
				header: R(() => [T("div", V, [T("div", H, [D(a, {
					color: I(r)(I(l).status),
					variant: "subtle",
					label: I(o)(`dromedary.answer.status.${I(l).status ?? "pending"}`),
					"data-testid": "dromedary-answer-status"
				}, null, 8, ["color", "label"]), I(l).verified ? (j(), S(a, {
					key: 0,
					color: "success",
					variant: "subtle",
					icon: "i-lucide-badge-check",
					label: I(o)("dromedary.answer.verified"),
					"data-testid": "dromedary-answer-verified"
				}, null, 8, ["label"])) : C("", !0)]), T("div", U, [I(y) ? C("", !0) : (j(), S(s, {
					key: 0,
					size: "sm",
					color: "neutral",
					variant: "ghost",
					icon: "i-lucide-square",
					loading: I(_),
					"data-testid": "dromedary-answer-cancel",
					onClick: i[0] ||= (e) => $("cancel")
				}, {
					default: R(() => [E(F(I(o)("dromedary.answer.cancel")), 1)]),
					_: 1
				}, 8, ["loading"])), I(l).status === "answered" && !I(l).verified ? (j(), S(s, {
					key: 1,
					size: "sm",
					color: "neutral",
					variant: "subtle",
					icon: "i-lucide-check",
					loading: I(_),
					"data-testid": "dromedary-answer-verify",
					onClick: i[1] ||= (e) => $("verify")
				}, {
					default: R(() => [E(F(I(o)("dromedary.answer.verify")), 1)]),
					_: 1
				}, 8, ["loading"])) : C("", !0)])])]),
				default: R(() => [
					I(d) ? (j(), S(c, {
						key: 0,
						color: "error",
						variant: "subtle",
						title: I(o)("dromedary.answer.action_failed"),
						class: "mb-3",
						"data-testid": "dromedary-answer-action-failed"
					}, null, 8, ["title"])) : C("", !0),
					I(l).failure ? (j(), S(c, {
						key: 1,
						color: "error",
						variant: "subtle",
						title: I(l).failure,
						class: "mb-3",
						"data-testid": "dromedary-answer-failure"
					}, null, 8, ["title"])) : C("", !0),
					I(y) ? C("", !0) : (j(), w("p", W, F(I(o)("dromedary.answer.working")), 1)),
					I(l).content ? (j(), w("p", G, F(I(l).content), 1)) : C("", !0),
					I(B).length > 0 ? (j(), w("div", K, [(j(!0), w(b, null, N(I(B), (n) => (j(), S(e, {
						key: n.id,
						chart: n
					}, {
						actions: R(() => [D(t, { chart: n }, null, 8, ["chart"])]),
						_: 2
					}, 1032, ["chart"]))), 128))])) : C("", !0),
					I(O).length > 0 ? (j(), S(u, {
						key: 5,
						class: "mt-4",
						"data-testid": "dromedary-answer-steps"
					}, {
						content: R(() => [T("div", q, [(j(!0), w(b, null, N(I(O), (e) => (j(), w("div", {
							key: e.position,
							class: "rounded-md border border-default p-3",
							"data-testid": `dromedary-step-${e.position}`
						}, [
							T("div", Y, [
								D(a, {
									color: "neutral",
									variant: "subtle",
									size: "sm",
									label: e.tool
								}, null, 8, ["label"]),
								e.row_count === null ? C("", !0) : (j(), w("span", ee, F(I(o)("dromedary.answer.rows", { count: e.row_count })), 1)),
								e.duration_ms === null ? C("", !0) : (j(), w("span", te, F(e.duration_ms) + " ms", 1))
							]),
							e.input ? (j(), w("pre", ne, F(e.input), 1)) : C("", !0),
							e.error ? (j(), w("p", re, F(e.error), 1)) : C("", !0)
						], 8, J))), 128))])]),
						default: R(() => [D(s, {
							color: "neutral",
							variant: "ghost",
							size: "sm",
							icon: "i-lucide-list-tree",
							"trailing-icon": "i-lucide-chevron-down",
							"data-testid": "dromedary-answer-steps-toggle"
						}, {
							default: R(() => [E(F(I(o)("dromedary.answer.steps", { count: I(O).length })), 1)]),
							_: 1
						})]),
						_: 1
					})) : C("", !0),
					I(y) && I(X)?.input_tokens !== void 0 ? (j(), w("p", ie, F(I(o)("dromedary.answer.tokens", {
						input: I(X).input_tokens,
						output: I(X).output_tokens ?? 0
					})), 1)) : C("", !0)
				]),
				_: 1
			}, 8, ["data-testid", "data-status"]);
		};
	}
}), Z = {
	key: 4,
	class: "space-y-4",
	"data-testid": "dromedary-conversation"
}, Q = ["data-testid"], $ = { class: "max-w-prose whitespace-pre-wrap rounded-lg bg-elevated px-4 py-2" }, ae = /* @__PURE__ */ O({
	__name: "[conversation]",
	setup(e) {
		let t = B(), { t: n } = z(), { client: r } = u("dromedary"), p = x(() => String(t.params.conversation)), h = P(null), g = P(null), O = M(!0), k = M(!1), A = x(() => s(g.value)), V = x(() => h.value?.title ?? n("dromedary.conversation.title"));
		async function H() {
			if (r) {
				O.value = !0, g.value = null;
				try {
					h.value = c(await r.GET("/conversations/{conversation}", { params: { path: { conversation: p.value } } })).data;
				} catch (e) {
					h.value = null, g.value = e;
				} finally {
					O.value = !1;
				}
			}
		}
		async function U() {
			if (r) {
				k.value = !1;
				try {
					c(await r.DELETE("/conversations/{conversation}", { params: { path: { conversation: p.value } } })), await l("/dromedary/conversations");
				} catch {
					k.value = !0;
				}
			}
		}
		return L(p, () => void H(), { immediate: !0 }), d({ title: () => V.value }), (e, t) => {
			let r = m, s = _, c = o, l = f, u = y, d = a, x = v;
			return j(), S(x, null, {
				header: R(() => [D(s, { title: I(V) }, {
					leading: R(() => [D(r, {
						to: "/dromedary/conversations",
						icon: "i-lucide-arrow-left",
						color: "neutral",
						variant: "ghost",
						"aria-label": I(n)("dromedary.back")
					}, null, 8, ["aria-label"])]),
					right: R(() => [I(h) ? (j(), S(r, {
						key: 0,
						icon: "i-lucide-trash-2",
						color: "neutral",
						variant: "ghost",
						"data-testid": "dromedary-conversation-delete",
						onClick: U
					}, {
						default: R(() => [E(F(I(n)("dromedary.conversation.delete")), 1)]),
						_: 1
					})) : C("", !0)]),
					_: 1
				}, 8, ["title"])]),
				body: R(() => [D(d, {
					"screen-key": "dromedary.conversation",
					record: I(p)
				}, {
					default: R(() => [I(A) === 403 ? (j(), S(c, { key: 0 })) : I(A) === 404 ? (j(), S(l, {
						key: 1,
						color: "neutral",
						variant: "subtle",
						icon: "i-lucide-search-x",
						title: I(n)("dromedary.conversation.not_found"),
						description: I(n)("dromedary.conversation.not_found_description"),
						"data-testid": "dromedary-conversation-not-found"
					}, null, 8, ["title", "description"])) : I(g) ? (j(), S(l, {
						key: 2,
						color: "error",
						title: I(n)("dromedary.conversation.load_failed"),
						"data-testid": "dromedary-conversation-failed"
					}, null, 8, ["title"])) : I(O) && !I(h) ? (j(), S(u, {
						key: 3,
						class: "h-40"
					})) : I(h) ? (j(), w("div", Z, [
						I(k) ? (j(), S(l, {
							key: 0,
							color: "error",
							variant: "subtle",
							title: I(n)("dromedary.conversation.delete_failed"),
							"data-testid": "dromedary-conversation-delete-failed"
						}, null, 8, ["title"])) : C("", !0),
						(j(!0), w(b, null, N(I(h).messages ?? [], (e) => (j(), w(b, { key: e.id }, [e.role === "user" ? (j(), w("div", {
							key: 0,
							class: "flex justify-end",
							"data-testid": `dromedary-question-${e.id}`
						}, [T("p", $, F(e.content), 1)], 8, Q)) : (j(), S(X, {
							key: 1,
							answer: e
						}, null, 8, ["answer"]))], 64))), 128)),
						D(i, {
							source: I(h).source,
							conversation: I(h).id,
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
export { ae as default };
