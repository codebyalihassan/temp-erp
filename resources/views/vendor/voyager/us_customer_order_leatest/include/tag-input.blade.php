{{-- Tag Input Feature --}}
@php
    $selectedTags = json_decode($order_taking->tag_names);
    $allTagsCollection = \App\QuoteTag::orderBy('name')->get();

    // Build an array of selected tag objects [{id:..., name:...}] to initialize the JS component
    $selectedTagObjectsArr = [];
    if (is_array($selectedTags) && count($selectedTags) > 0) {
        $selectedTagObjectsArr = $allTagsCollection->whereIn('name', $selectedTags)
            ->map(function($t){ return ['id' => $t->id, 'name' => $t->name]; })
            ->values()
            ->toArray();
    }

    // Keep a legacy mapping (id => name) for backward compatibility if needed
    $selctedTagsWithIds = $allTagsCollection->whereIn('name', $selectedTags)->pluck('name', 'id')->toJson();

    // available tags as id => name array for suggestions
    $allTags = $allTagsCollection->pluck('name', 'id')->toArray();
@endphp

{{-- CSS Styles --}}
<style>
    /* Tag Input Feature Styles */
    .tag-input-container {
        position: relative;
    }

    .tag-suggestions {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: #fff;
        border: 1px solid black;
        border-top: none;
        max-height: 200px;
        overflow-y: auto;
        z-index: 1000;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .tag-suggestion-item {
        padding: 8px 12px;
        cursor: pointer;
        border-bottom: 1px solid #e0e0e0;
        color: #76838f;
        transition: background-color 0.2s;
    }

    .tag-suggestion-item:hover {
        background-color: #f7f7f9;
    }

    .tag-suggestion-item:last-child {
        border-bottom: none;
    }

    .tag-chips {
        min-height: 30px;
    }

    .tag-chip {
        display: inline-flex;
        align-items: center;
        padding: 5px 10px;
        background-color: #337ab7;
        color: #fff;
        border-radius: 3px;
        font-size: 13px;
        font-weight: normal;
    }

    .tag-chip .tag-remove {
        color: #fff;
        font-size: 16px;
        line-height: 1;
        opacity: 0.8;
        cursor: pointer;
        margin-left: 6px;
        font-weight: bold;
    }

    .tag-chip .tag-remove:hover {
        opacity: 1;
    }
</style>


{{-- HTML Markup --}}
<div class="col-md-12" style="margin-bottom: 20px;">
    <label for="tag-input" style="font-weight: bold; margin-bottom: 5px; display: block;">Tag:</label>
    <div class="tag-input-container" style="position: relative;">
        <input type="text" 
               id="tag-input" 
               class="form-control" 
               placeholder="Type a tag and press Enter"
               autocomplete="off"
               style="border: 1px solid black; border-radius: 0px;">
        <div id="tag-suggestions" class="tag-suggestions" style="display: none;"></div>
    </div>
    <div id="tag-chips" class="tag-chips" style="margin-top: 10px; display: flex; flex-wrap: wrap; gap: 5px;">
        @if(@$currentTag)
            <span class="tag-chip" data-tag="{{$currentTag}}">
                {{$currentTag}}
                <span class="tag-remove">×</span>
            </span>
        @endif
    </div>
    <input type="hidden" id="selected-tags" name="tag" value='@json($selectedTagObjectsArr)'>
    <small class="text-muted" style="display: block; margin-top: 5px;">Select existing tag or create new one</small>
    <script>
        // Make tags available to JavaScript. Provide an array of selected tags so mulwhe i tiple tags initialize correctly.
        window.tagInputData = {
            availableTags: @json($allTags),
            // keep legacy single-tag fields present but prefer `selectedTags` array
            currentTagId: null,
            currentTagName: @json(@$selctedTagsWithIds),
            selectedTags: @json($selectedTagObjectsArr)
        };
    </script>
</div>

{{-- JavaScript --}}
<script>
    // Tag Input Feature JavaScript
    (function() {
        // Get available tags from window (set in PHP above)
        const tagData = window.tagInputData || { availableTags: {}, currentTagId: null, currentTagName: '' };
        const availableTags = tagData.availableTags || {};
        const tagInput = document.getElementById('tag-input');
        const tagSuggestions = document.getElementById('tag-suggestions');
        const tagChips = document.getElementById('tag-chips');
        const selectedTagsInput = document.getElementById('selected-tags');

        // Maintain an array of selected tags: {id: string, name: string}
        let selectedTags = [];

        // Initialize selectedTags from server-provided values
        if (tagData.currentTagId) {
            // single existing tag id provided
            const id = String(tagData.currentTagId);
            const name = tagData.currentTagName || availableTags[id] || '';
            if (name) selectedTags.push({ id: id, name: name });
        } else if (selectedTagsInput.value) {
            // Try to parse JSON array or comma-separated list
            try {
                const parsed = JSON.parse(selectedTagsInput.value);
                if (Array.isArray(parsed)) {
                    parsed.forEach(function(p){
                        if (typeof p === 'object' && p !== null) {
                            selectedTags.push({ id: String(p.id || p.value || p.name || ''), name: String(p.name || p.label || p.value || '') });
                        } else {
                            // simple string - try to map to existing tag name
                            const id = String(p);
                            const name = availableTags[id] || id;
                            selectedTags.push({ id: id, name: name });
                        }
                    });
                }
            } catch (e) {
                // fallback to comma separated
                const parts = selectedTagsInput.value.split(',').map(s => s.trim()).filter(Boolean);
                parts.forEach(function(part){
                    // if part matches an id -> map to name
                    const name = availableTags[part] || part;
                    selectedTags.push({ id: part, name: name });
                });
            }
        }

        // Filter suggestions based on input
        function filterSuggestions(query) {
            if (!query || query.trim() === '') {
                return [];
            }
            query = query.toLowerCase().trim();
            const matches = [];
            for (const [id, name] of Object.entries(availableTags)) {
                if (name.toLowerCase().includes(query)) {
                    matches.push({ id: id, name: name });
                }
            }
            return matches.slice(0, 5); // Limit to 5 suggestions
        }

        // Show suggestions dropdown
        function showSuggestions(suggestions) {
            console.log("suggestions",suggestions)
            if (suggestions.length === 0) {
                tagSuggestions.querySelectorAll('.tag-suggestion-item').forEach(item => item.remove());
                tagSuggestions.style.display = 'none';
                return;
            }
            tagSuggestions.innerHTML = '';
            suggestions.forEach(function(suggestion) {
                const item = document.createElement('div');
                item.className = 'tag-suggestion-item';
                item.textContent = suggestion.name;
                item.setAttribute('data-id', suggestion.id);
                item.setAttribute('data-name', suggestion.name);
                item.addEventListener('click', function() {
                    selectTag(suggestion.id, suggestion.name);
                });
                tagSuggestions.appendChild(item);
            });
            tagSuggestions.style.display = 'block';
        }

        // Hide suggestions dropdown
        function hideSuggestions() {
            tagSuggestions.style.display = 'none';
        }

        // Escape HTML to prevent injection when rendering tag names
        function escapeHtml(unsafe) {
            if (unsafe === null || unsafe === undefined) return '';
            return String(unsafe).replace(/[&<>"'`]/g, function (s) {
                return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;',"`":'&#96;'})[s];
            });
        }

        // Add tag chip (appends if not exists)
        function addTagChip(tagId, tagName) {
            if (!tagChips) {
                console.error('Tag chips container not found');
                return;
            }
            // prevent duplicates by id or name
            const exists = Array.from(tagChips.querySelectorAll('.tag-chip')).some(function(c){
                return c.getAttribute('data-id') === String(tagId) || c.getAttribute('data-name') === String(tagName);
            });
            if (exists) return;

            const chip = document.createElement('span');
            chip.className = 'tag-chip';
            chip.setAttribute('data-id', tagId);
            chip.setAttribute('data-name', tagName);
            chip.innerHTML = `<span class="tag-text">${escapeHtml(tagName)}</span> <span class="tag-remove">×</span>`;

            const removeBtn = chip.querySelector('.tag-remove');
            removeBtn.addEventListener('click', function() {
                removeTag(tagId, tagName);
            });

            tagChips.appendChild(chip);
        }

        // Remove tag by id or name
        function removeTag(tagId, tagName) {
            // remove chip element
            const chips = Array.from(tagChips.querySelectorAll('.tag-chip'));
            for (const c of chips) {
                if ((tagId && c.getAttribute('data-id') === String(tagId)) || (tagName && c.getAttribute('data-name') === String(tagName))) {
                    c.remove();
                }
            }

            // remove from selectedTags array
            selectedTags = selectedTags.filter(function(t){
                return !( (tagId && String(t.id) === String(tagId)) || (tagName && String(t.name) === String(tagName)) );
            });

            updateHiddenInput();
        }

        // Select tag (existing or new)
        function selectTag(tagId, tagName) {
            // normalize
            tagId = String(tagId);
            tagName = String(tagName);

            // prevent duplicate
            const exists = selectedTags.some(function(t){ return String(t.id) === tagId || String(t.name) === tagName; });
            if (exists) {
                // still clear input and hide
                tagInput.value = '';
                hideSuggestions();
                return;
            }

            selectedTags.push({ id: tagId, name: tagName });
            addTagChip(tagId, tagName);
            updateHiddenInput();
            tagInput.value = '';
            hideSuggestions();
        }

        // Create new tag
        function createNewTag(tagName) {
            tagName = tagName.trim();
            if (!tagName) {
                return false;
            }

            // Check if tag already exists (case-insensitive)
            let existingId = null;
            for (const [id, name] of Object.entries(availableTags)) {
                if (name.toLowerCase() === tagName.toLowerCase()) {
                    existingId = id;
                    break;
                }
            }

            if (existingId) {
                // Tag exists, select it
                selectTag(existingId, availableTags[existingId]);
                return true;
            } else {
                // New tag - use the name as id so backend can create if necessary
                const newId = tagName;
                selectTag(newId, tagName);
                return true;
            }
        }

        // Handle Enter key press - centralized function
        function handleEnterKey(e, source) {
            console.log(source + ' - Key:', e.key, e.keyCode, e.which);
            
            if (e.keyCode === 13 || e.which === 13 || e.key === 'Enter') {
                console.log(source + ' - Enter detected, processing tag');
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                
                const query = tagInput.value.trim();
                console.log('Query:', query);
                
                if (!query) {
                    console.log('Empty query');
                    return false;
                }
                
                const visibleSuggestions = tagSuggestions.querySelectorAll('.tag-suggestion-item');
                
                if (visibleSuggestions.length > 0) {
                    let exactMatch = null;
                    visibleSuggestions.forEach(function(item) {
                        if (item.textContent.trim().toLowerCase() === query.toLowerCase()) {
                            exactMatch = item;
                        }
                    });

                    if (exactMatch) {
                        console.log('Exact match - selecting');
                        selectTag(exactMatch.getAttribute('data-id'), exactMatch.getAttribute('data-name'));
                    } else if (visibleSuggestions.length === 1) {
                        console.log('Single suggestion - selecting');
                        console.log('Selecting tag:', visibleSuggestions[0].getAttribute('data-name'));
                        selectTag(visibleSuggestions[0].getAttribute('data-id'), visibleSuggestions[0].getAttribute('data-name'));
                    } else {
                        console.log('Multiple suggestions - creating new');
                        createNewTag(query);
                    }
                } else {
                    console.log('No suggestions - creating new tag');
                    createNewTag(query);
                }
                
                return false;
            }
            return true;
        }

        // Debug: Check if elements are found
        console.log('Tag input element found:', !!tagInput);
        console.log('Tag suggestions element found:', !!tagSuggestions);

        
        // Input event handler
        if (tagInput) {
            tagInput.addEventListener('input', function(e) {
                const query = e.target.value;
                if (query) {
                    const suggestions = filterSuggestions(query);
                    showSuggestions(suggestions);

                    
                        const visibleSuggestions = tagSuggestions.querySelectorAll('.tag-suggestion-item');

                        console.log('Visible suggestions:', visibleSuggestions);
                        
                } else {
                    hideSuggestions();
                }
            });

            // Keypress handler
            tagInput.addEventListener('keypress', function(e) {
                handleEnterKey(e, 'KEYPRESS');
            }, true);

            // Keydown handler
            tagInput.addEventListener('keydown', function(e) {
                if (e.keyCode === 13 || e.which === 13 || e.key === 'Enter') {
                    handleEnterKey(e, 'KEYDOWN');
                } else if (e.keyCode === 27 || e.which === 27 || e.key === 'Escape') {
                    hideSuggestions();
                    tagInput.blur();
                }
            }, true);

            // Document level handler - capture phase
            document.addEventListener('keydown', function(e) {
                if (document.activeElement === tagInput) {
                    handleEnterKey(e, 'DOCUMENT');
                }
            }, true);

            // Prevent form submission
            const parentForm = tagInput.closest('form');
            if (parentForm) {
                console.log('Form found, adding submit prevention');
                parentForm.addEventListener('submit', function(e) {
                    if (document.activeElement === tagInput) {
                        console.log('PREVENTING form submit');
                        e.preventDefault();
                        e.stopPropagation();
                        return false;
                    }
                }, true);
            }

            // Click outside to hide suggestions
            document.addEventListener('click', function(e) {
                if (!tagInput.contains(e.target) && !tagSuggestions.contains(e.target)) {
                    hideSuggestions();
                }
            });
        } else {
            console.error('Tag input element NOT found!');
        }

        // Update hidden input to reflect selectedTags array
        function updateHiddenInput(){
            try{
                selectedTagsInput.value = JSON.stringify(selectedTags);
            }catch(e){
                // fallback to comma-separated names
                selectedTagsInput.value = selectedTags.map(t=>t.id || t.name).join(',');
            }
        }

        // Initialize: render chips for any pre-selected tags
        if (selectedTags.length > 0) {
            selectedTags.forEach(function(t){ addTagChip(t.id, t.name); });
            updateHiddenInput();
        }
    })();
</script>

