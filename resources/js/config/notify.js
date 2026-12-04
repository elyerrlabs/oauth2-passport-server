import { Notyf } from "notyf";

const notyf = new Notyf({
  duration: 10000,
  ripple: true,
  dismissible: true,
  position: {
    x: "right",
    y: "top",
  },
  types: [
    {
      type: "success",
      background: "var(--success-color, #28a745)",
      icon: {
        className: "mdi mdi-check-circle",
        tagName: "i",
        color: "#fff",
      },
    },
    {
      type: "error",
      background: "var(--error-color, #dc3545)",
      icon: {
        className: "mdi mdi-close-circle",
        tagName: "i",
        color: "#fff",
      },
    },
    {
      type: "warning",
      background: "var(--warning-color, #432dd7)",
      icon: {
        className: "mdi mdi-close-circle",
        tagName: "i",
        color: "#1c1a10",
      },
    },
  ],
});

export const $notify = notyf;