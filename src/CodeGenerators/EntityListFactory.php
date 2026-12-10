<?php
namespace Apie\TypescriptClientBuilder\CodeGenerators;

use Apie\Core\BoundedContext\BoundedContextHashmap;
use Apie\Core\Context\ApieContext;
use Apie\Core\ContextConstants;
use Apie\Core\Metadata\Fields\FieldInterface;
use Apie\Core\Metadata\MetadataFactory;
use Apie\Core\Metadata\MetadataInterface;

final class EntityListFactory
{
    /**
     * @param \ReflectionClass<EntityInterface> $entityClass
     * @return array<int, array<string, mixed>>
     */
    public function createTodoList(\ReflectionClass $entityClass, ApieContext $context): array
    {
        $todoList = [];
        $todoList[] = ['type' => 'createEntity', 'name' => $entityClass->getShortName()];
        $properties = [];
        $creationMetadata = MetadataFactory::getCreationMetadata($entityClass, $context);
        $modificationMetadata = MetadataFactory::getModificationMetadata($entityClass, $context);
        $resultMetadata = MetadataFactory::getResultMetadata($entityClass, $context);
        $creationFields = $this->getFields($creationMetadata);
        $modificationFields = $this->getFields($modificationMetadata);
        $resultFields = $this->getFields($resultMetadata);
        $foundProperties = array_keys(array_merge($creationFields, $modificationFields, $resultFields));
        foreach ($foundProperties as $propertyName) {
            $properties[$propertyName] = [
                'type' => 'createProperty',
                'entityName' => $entityClass->getShortName(),
                'propertyName' => $propertyName,
                'writableOnCreation' => isset($creationFields[$propertyName]),
                'writableOnModification' => isset($modificationFields[$propertyName]),
                'readable' => isset($resultFields[$propertyName]),
            ];
        }
        $todoList = [...$todoList, ...array_values($properties)];
        return $todoList;
    }

    /**
     * Fields filled from the context are not exposed by the API, so they are left out.
     *
     * @return array<string, FieldInterface>
     */
    private function getFields(MetadataInterface $metadata): array
    {
        return array_filter(
            $metadata->getHashmap()->toArray(),
            fn (FieldInterface $field) => $field->isField()
        );
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function createTodolistPerBoundedContext(BoundedContextHashmap $boundedContextHashmap): array
    {
        $result = [];
        // TODO use ApieContext builder?
        $context = new ApieContext(['code-gen' => 1, ContextConstants::REST_API => true,]);
        foreach ($boundedContextHashmap as $boundedContext) {
            $todoList = [];
            foreach ($boundedContext->resources as $entityClass) {
                $todoList = [
                    ...$todoList,
                    ...$this->createTodoList(
                        $entityClass,
                        $context->withContext(ContextConstants::BOUNDED_CONTEXT_ID, $boundedContext->getId()->toNative())
                            ->registerInstance($boundedContext)
                            ->registerInstance($boundedContext->getId())
                    )
                ];
            }
            $result[$boundedContext->getId()->toNative()] = $todoList;
        }
        return $result;
    }
}
