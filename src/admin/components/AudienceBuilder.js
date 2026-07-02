import { Button } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

export default function AudienceBuilder({ canAdd, selectedLabel, onAdd }) {
  return (
    <div className="pbm-react-audience-builder">
      {selectedLabel && <p className="description">{selectedLabel}</p>}
      <Button className="pbm-button-dark" variant="secondary" onClick={onAdd} disabled={!canAdd}>
        {__('Añadir a lista global de audiencias', 'wc-pbm')}
      </Button>
    </div>
  );
}
