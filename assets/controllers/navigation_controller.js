import { Controller } from "@hotwired/stimulus";

// Opens and closes the main menu on small screens.
export default class extends Controller {
    static targets = ["menu", "toggle"];

    toggle() {
        const open = this.menuTarget.classList.toggle("hidden") === false;
        this.toggleTarget.setAttribute("aria-expanded", String(open));
    }
}
