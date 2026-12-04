import argparse
import shutil
from pathlib import Path

from llama_index.core import Settings, SimpleDirectoryReader, StorageContext, VectorStoreIndex
from llama_index.core.text_splitter import SentenceSplitter
from llama_index.embeddings.ollama import OllamaEmbedding

AGENT_DIR = Path(__file__).parent
KNOWLEDGE_BASE_PATH = AGENT_DIR / "knowledge.md"
STORAGE_PATH = AGENT_DIR / "storage"

EMBED_MODEL_NAME = "nomic-embed-text"
OLLAMA_BASE_URL = "http://localhost:11434"


def build_index() -> VectorStoreIndex:
    Settings.embed_model = OllamaEmbedding(model_name=EMBED_MODEL_NAME, base_url=OLLAMA_BASE_URL)

    documents = SimpleDirectoryReader(input_files=[str(KNOWLEDGE_BASE_PATH)]).load_data()
    nodes = SentenceSplitter(chunk_size=200, chunk_overlap=20).get_nodes_from_documents(documents)
    storage_context = StorageContext.from_defaults()
    index = VectorStoreIndex(nodes, storage_context=storage_context)
    storage_context.persist(persist_dir=str(STORAGE_PATH))
    return index


def rebuild_index() -> VectorStoreIndex:
    if STORAGE_PATH.exists():
        shutil.rmtree(STORAGE_PATH)
    return build_index()


def main() -> None:
    parser = argparse.ArgumentParser(description="Build the Bloom knowledge base vector index")
    parser.add_argument("--build", action="store_true", help="build the vector index from knowledge.md and persist it to storage/")
    parser.add_argument("--rebuild", action="store_true", help="delete existing storage, then build the index from scratch")
    arguments = parser.parse_args()

    if not (arguments.build or arguments.rebuild):
        parser.print_help()
        return

    if arguments.rebuild:
        rebuild_index()
    else:
        build_index()
    print(f"Knowledge base indexed and persisted to {STORAGE_PATH}")


if __name__ == "__main__":
    main()
