import { registerControllers, startStimulusApp } from "vite-plugin-symfony/stimulus/helpers";

const app = startStimulusApp();

registerControllers(
    app,
    import.meta.glob("./controllers/*_controller.js", {
        query: "?stimulus",
        eager: true,
    }),
);
