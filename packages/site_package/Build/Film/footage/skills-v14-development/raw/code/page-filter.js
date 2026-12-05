import { LitElement, html } from 'lit';

/**
 * <film-page-filter label="…">: a search field that hides the rows of the
 * enclosed table whose data-title does not contain the query. No jQuery.
 */
export class FilmPageFilter extends LitElement {
  static properties = {
    label: { type: String },
    query: { state: true },
  };

  // Light DOM, so the backend's own form and table styles apply; the field goes above the table.
  createRenderRoot() {
    this.renderOptions.renderBefore = this.firstChild;
    return this;
  }

  constructor() {
    super();
    this.label = 'Filter';
    this.query = '';
  }

  updated() {
    const query = this.query.trim().toLowerCase();
    for (const row of this.querySelectorAll('tbody tr[data-title]')) {
      row.hidden = query !== '' && !row.dataset.title.toLowerCase().includes(query);
    }
  }

  render() {
    return html`
      <label class="form-label" for="film-page-filter">${this.label}</label>
      <input id="film-page-filter" class="form-control mb-3" type="search"
        .value=${this.query} @input=${(event) => { this.query = event.target.value; }}>
    `;
  }
}

customElements.define('film-page-filter', FilmPageFilter);
